<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Setting;
use App\Services\MikrotikService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceApiController extends Controller
{
    protected $mikrotikService;

    public function __construct(MikrotikService $mikrotikService)
    {
        $this->mikrotikService = $mikrotikService;
    }

    /**
     * GET /api/attendance
     */
    public function getAttendance(Request $request)
    {
        $query = Absensi::with('pegawai');

        if ($request->filled('tanggal')) {
            $query->where('tanggal', $request->input('tanggal'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $records = $query->orderBy('tanggal', 'desc')->paginate(50);

        return response()->json([
            'success' => true,
            'message' => 'Data absensi berhasil diambil',
            'data'    => $records,
        ]);
    }

    /**
     * GET /api/attendance/today
     */
    public function getToday()
    {
        $tz = Setting::get('timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->toDateString();

        $records = Absensi::with('pegawai')
            ->where('tanggal', $today)
            ->get();

        return response()->json([
            'success'   => true,
            'tanggal'   => $today,
            'total'     => $records->count(),
            'hadir'     => $records->where('status', 'HADIR')->count(),
            'terlambat' => $records->where('status', 'TERLAMBAT')->count(),
            'data'      => $records,
        ]);
    }

    /**
     * GET /api/monitoring
     */
    public function getMonitoring()
    {
        $result = $this->mikrotikService->getActiveHotspotUsers();

        return response()->json([
            'success' => $result['success'],
            'total'   => count($result['data'] ?? []),
            'data'    => $result['data'] ?? [],
        ]);
    }

    /**
     * POST /api/mikrotik/test
     */
    public function testMikrotik(Request $request)
    {
        $result = $this->mikrotikService->testConnection();
        return response()->json($result);
    }

    /**
     * POST /api/attendance/sync
     */
    public function syncAttendance()
    {
        $result = $this->mikrotikService->syncAttendance();
        return response()->json($result);
    }
}
