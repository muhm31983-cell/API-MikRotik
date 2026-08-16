<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Services\MikrotikService;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    protected $mikrotikService;

    public function __construct(MikrotikService $mikrotikService)
    {
        $this->mikrotikService = $mikrotikService;
    }

    public function index()
    {
        $result = $this->mikrotikService->getActiveHotspotUsers(1);
        $activeUsers = $result['data'] ?? [];
        $isOnline = $result['success'];
        $errorMessage = $result['message'] ?? null;

        // Cocokkan data hotspot aktif dengan data pegawai di database
        $registeredUsers = Pegawai::all()->keyBy(function ($item) {
            return strtolower($item->username_hotspot);
        });

        foreach ($activeUsers as &$user) {
            $usernameKey = strtolower($user['username']);
            if (isset($registeredUsers[$usernameKey])) {
                $pegawai = $registeredUsers[$usernameKey];
                $user['nama_pegawai'] = $pegawai->nama;
                $user['nip'] = $pegawai->nip;
                $user['divisi'] = $pegawai->divisi;
                $user['is_registered'] = true;
            } else {
                $user['nama_pegawai'] = 'Tamu / Belum Terdaftar';
                $user['nip'] = '-';
                $user['divisi'] = '-';
                $user['is_registered'] = false;
            }
            $user['status_online'] = true;
        }

        return view('monitoring.index', compact('activeUsers', 'isOnline', 'errorMessage'));
    }

    /**
     * Endpoint API JSON untuk AJAX Auto-Refresh
     */
    public function apiMonitoring()
    {
        $result = $this->mikrotikService->getActiveHotspotUsers(1);
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'data'    => [],
            ]);
        }

        $activeUsers = $result['data'];
        $registeredUsers = Pegawai::all()->keyBy(function ($item) {
            return strtolower($item->username_hotspot);
        });

        foreach ($activeUsers as &$user) {
            $usernameKey = strtolower($user['username']);
            if (isset($registeredUsers[$usernameKey])) {
                $pegawai = $registeredUsers[$usernameKey];
                $user['nama_pegawai'] = $pegawai->nama;
                $user['nip'] = $pegawai->nip;
                $user['divisi'] = $pegawai->divisi;
                $user['is_registered'] = true;
            } else {
                $user['nama_pegawai'] = 'Tamu / Belum Terdaftar';
                $user['nip'] = '-';
                $user['divisi'] = '-';
                $user['is_registered'] = false;
            }
            $user['status_online'] = true;
        }

        return response()->json([
            'success'   => true,
            'total'     => count($activeUsers),
            'timestamp' => now()->format('H:i:s'),
            'data'      => $activeUsers,
        ]);
    }
}
