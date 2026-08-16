<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\AttendanceLog;
use App\Models\Pegawai;
use App\Models\Setting;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class MikrotikService
{
    protected $api;

    public function __construct(MikrotikRouterosApi $api)
    {
        $this->api = $api;
    }

    /**
     * Ambil kredensial MikroTik dari database settings / config env
     */
    public function getCredentials(): array
    {
        return [
            'ip'       => Setting::get('mikrotik_ip', config('services.mikrotik.ip', '192.168.10.1')),
            'port'     => (int) Setting::get('mikrotik_port', config('services.mikrotik.port', 8728)),
            'username' => Setting::get('mikrotik_user', config('services.mikrotik.username', 'admin')),
            'password' => Setting::get('mikrotik_password', config('services.mikrotik.password', '')),
            'ssl'      => (bool) Setting::get('mikrotik_ssl', false),
        ];
    }

    /**
     * Test Koneksi ke MikroTik
     */
    public function testConnection(?array $customConfig = null, int $timeout = 1): array
    {
        $config = $customConfig ?? $this->getCredentials();

        try {
            $this->api->connect(
                $config['ip'],
                $config['username'],
                $config['password'],
                (int) $config['port'],
                (bool) ($config['ssl'] ?? false),
                $timeout
            );

            // Ambil nama identitas router
            $identityData = $this->api->comm('/system/identity/print');
            $identityName = $identityData[0]['name'] ?? 'MikroTik Router';

            $this->api->disconnect();

            // Log sukses
            AttendanceLog::create([
                'status'  => 'success',
                'type'    => 'connection_test',
                'message' => "Berhasil terhubung ke MikroTik: {$identityName} ({$config['ip']})",
                'details' => ['ip' => $config['ip'], 'identity' => $identityName],
            ]);

            return [
                'success' => true,
                'message' => "Connected to MikroTik ({$identityName})",
                'identity' => $identityName,
            ];
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            Log::error("MikroTik Connection Failed: " . $errorMessage);

            // Log error
            AttendanceLog::create([
                'status'  => 'error',
                'type'    => 'connection_test',
                'message' => "Koneksi ke MikroTik gagal: " . $errorMessage,
                'details' => ['ip' => $config['ip'], 'error' => $errorMessage],
            ]);

            return [
                'success' => false,
                'message' => "Connection Failed: " . $errorMessage,
            ];
        }
    }

    /**
     * Mengambil daftar user aktif dari Hotspot MikroTik (/ip/hotspot/active)
     */
    public function getActiveHotspotUsers(int $timeout = 1): array
    {
        $config = $this->getCredentials();

        try {
            $this->api->connect(
                $config['ip'],
                $config['username'],
                $config['password'],
                (int) $config['port'],
                (bool) ($config['ssl'] ?? false),
                $timeout
            );

            $activeUsers = $this->api->comm('/ip/hotspot/active/print');
            $this->api->disconnect();

            $formatted = [];
            foreach ($activeUsers as $user) {
                if (isset($user['user'])) {
                    $formatted[] = [
                        'username'     => $user['user'] ?? '',
                        'address'      => $user['address'] ?? '',
                        'mac_address'  => $user['mac-address'] ?? '',
                        'uptime'       => $user['uptime'] ?? '',
                        'bytes_in'     => $user['bytes-in'] ?? '0',
                        'bytes_out'    => $user['bytes-out'] ?? '0',
                        'login_by'     => $user['login-by'] ?? 'http',
                        'server'       => $user['server'] ?? '',
                    ];
                }
            }

            return [
                'success' => true,
                'data'    => $formatted,
            ];
        } catch (Exception $e) {
            Log::error("MikroTik Fetch Active Users Failed: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data'    => [],
            ];
        }
    }

    /**
     * Core Algorithm: Sinkronisasi Absensi dari MikroTik Hotspot Active
     */
    public function syncAttendance(): array
    {
        $tz = Setting::get('timezone', 'Asia/Jakarta');
        date_default_timezone_set($tz);

        $today = Carbon::now($tz)->toDateString();
        $currentTimeStr = Carbon::now($tz)->toTimeString();
        $nowCarbon = Carbon::now($tz);

        // Ambil Aturan Absensi
        $batasKeterlambatanStr = Setting::get('batas_keterlambatan', '08:00'); // e.g. 08:00
        if (strlen($batasKeterlambatanStr) === 5) {
            $batasKeterlambatanStr .= ':00';
        }

        // Ambil data aktif dari MikroTik
        $activeResult = $this->getActiveHotspotUsers();

        if (!$activeResult['success']) {
            AttendanceLog::create([
                'status'  => 'error',
                'type'    => 'sync',
                'message' => 'Gagal mengambil data user aktif dari MikroTik: ' . $activeResult['message'],
            ]);

            return [
                'success' => false,
                'message' => $activeResult['message'],
                'synced_count' => 0,
            ];
        }

        $activeHotspotList = $activeResult['data'];
        $syncedCount = 0;
        $updatedCount = 0;
        $activeUsernames = [];

        foreach ($activeHotspotList as $activeItem) {
            $username = trim($activeItem['username']);
            $ip = $activeItem['address'];
            $mac = $activeItem['mac_address'];

            if (empty($username)) continue;

            $activeUsernames[] = strtolower($username);

            // Cari pegawai berdasarkan username hotspot atau MAC address
            $pegawai = Pegawai::where('status', true)
                ->where(function ($query) use ($username, $mac) {
                    $query->whereRaw('LOWER(username_hotspot) = ?', [strtolower($username)]);
                    if (!empty($mac)) {
                        $query->orWhere('mac_address', $mac);
                    }
                })->first();

            if (!$pegawai) {
                continue; // Username hotspot bukan pegawai terdaftar
            }

            // Update MAC address pegawai jika belum tersimpan
            if (empty($pegawai->mac_address) && !empty($mac)) {
                $pegawai->update(['mac_address' => $mac]);
            }

            // Cek apakah pegawai sudah memiliki record absensi hari ini
            $absensi = Absensi::where('pegawai_id', $pegawai->id)
                ->where('tanggal', $today)
                ->first();

            if (!$absensi) {
                // Record Baru: Pegawai baru saja login hari ini!
                $isLate = $currentTimeStr > $batasKeterlambatanStr;
                $status = $isLate ? 'TERLAMBAT' : 'HADIR';

                Absensi::create([
                    'pegawai_id'   => $pegawai->id,
                    'tanggal'      => $today,
                    'jam_masuk'    => $currentTimeStr,
                    'jam_pulang'   => $currentTimeStr, // Inisialisasi estimasi jam pulang = waktu terdeteksi aktif
                    'status'       => $status,
                    'durasi_menit' => 0,
                    'ip_address'   => $ip,
                    'mac_address'  => $mac,
                    'keterangan'   => 'Absen via Hotspot MikroTik (' . $activeItem['uptime'] . ')',
                ]);

                $syncedCount++;
            } else {
                // Record Sudah Ada: Update jam_pulang (estimasi waktu terakhir online) & hitung durasi
                $jamMasukCarbon = Carbon::parse($today . ' ' . $absensi->jam_masuk, $tz);
                $durasiMenit = max(0, $jamMasukCarbon->diffInMinutes($nowCarbon));

                $absensi->update([
                    'jam_pulang'   => $currentTimeStr,
                    'durasi_menit' => $durasiMenit,
                    'ip_address'   => $ip ?: $absensi->ip_address,
                    'mac_address'  => $mac ?: $absensi->mac_address,
                ]);

                $updatedCount++;
            }
        }

        // Simpan log hasil sync
        $logMessage = "Sinkronisasi berhasil: {$syncedCount} absensi baru, {$updatedCount} absensi diperbarui.";
        AttendanceLog::create([
            'status'  => 'success',
            'type'    => 'sync',
            'message' => $logMessage,
            'details' => [
                'active_hotspot_count' => count($activeHotspotList),
                'new_attendance' => $syncedCount,
                'updated_attendance' => $updatedCount,
            ],
        ]);

        return [
            'success'      => true,
            'message'      => $logMessage,
            'synced_count' => $syncedCount,
            'updated_count' => $updatedCount,
            'active_count' => count($activeHotspotList),
        ];
    }
}
