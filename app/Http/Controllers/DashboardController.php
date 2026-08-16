<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Services\MikrotikService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected $mikrotikService;

    public function __construct(MikrotikService $mikrotikService)
    {
        $this->mikrotikService = $mikrotikService;
    }

    public function index()
    {
        $tz = Setting::get('timezone', 'Asia/Jakarta');
        date_default_timezone_set($tz);
        $today = Carbon::now($tz)->toDateString();

        // 1. Metrics Overview
        $totalPegawai = Pegawai::where('status', true)->count();

        $absensiHariIni = Absensi::with('pegawai')
            ->where('tanggal', $today)
            ->get();

        $hadirHariIni = $absensiHariIni->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $terlambatHariIni = $absensiHariIni->where('status', 'TERLAMBAT')->count();
        $izinHariIni = $absensiHariIni->where('status', 'IZIN')->count();
        $sakitHariIni = $absensiHariIni->where('status', 'SAKIT')->count();
        $alphaHariIni = $absensiHariIni->where('status', 'ALPHA')->count();

        $belumHadir = max(0, $totalPegawai - ($hadirHariIni + $izinHariIni + $sakitHariIni));

        // Pegawai yang sudah pulang (jam_pulang != jam_masuk dan durasi > 0 atau di luar jam kerja)
        $jamPulangConfig = Setting::get('jam_pulang', '17:00');
        $currentTime = Carbon::now($tz)->format('H:i');
        
        $sudahPulang = $absensiHariIni->filter(function ($item) use ($currentTime, $jamPulangConfig) {
            return ($item->durasi_menit > 30 && $item->jam_pulang !== $item->jam_masuk) 
                || ($currentTime >= $jamPulangConfig && $item->jam_masuk != null);
        })->count();

        // 2. Fetch Active Hotspot Users & Connection Status with fast 1s timeout & caching
        $hotspotActiveResult = \Illuminate\Support\Facades\Cache::remember('dash_active_users', 15, function() {
            return $this->mikrotikService->getActiveHotspotUsers(1);
        });
        $onlineWifiCount = $hotspotActiveResult['success'] ? count($hotspotActiveResult['data']) : 0;
        $activeHotspotData = $hotspotActiveResult['data'] ?? [];

        $mikrotikStatus = \Illuminate\Support\Facades\Cache::remember('dash_mikrotik_status', 15, function() {
            return $this->mikrotikService->testConnection(null, 1);
        });

        // 3. Data Grafik Kehadiran 7 Hari Terakhir
        $chartDates = [];
        $chartHadir = [];
        $chartTerlambat = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now($tz)->subDays($i)->toDateString();
            $label = Carbon::now($tz)->subDays($i)->translatedFormat('d M');
            $chartDates[] = $label;

            $dayRecords = Absensi::where('tanggal', $date)->get();
            $chartHadir[] = $dayRecords->where('status', 'HADIR')->count();
            $chartTerlambat[] = $dayRecords->where('status', 'TERLAMBAT')->count();
        }

        // 4. Daftar Absensi Terbaru Hari Ini
        $recentAbsensi = Absensi::with('pegawai')
            ->where('tanggal', $today)
            ->orderBy('updated_at', 'desc')
            ->take(10)
            ->get();

        return view('dashboard.index', compact(
            'totalPegawai',
            'hadirHariIni',
            'belumHadir',
            'onlineWifiCount',
            'sudahPulang',
            'terlambatHariIni',
            'izinHariIni',
            'sakitHariIni',
            'alphaHariIni',
            'mikrotikStatus',
            'chartDates',
            'chartHadir',
            'chartTerlambat',
            'recentAbsensi',
            'activeHotspotData'
        ));
    }
}
