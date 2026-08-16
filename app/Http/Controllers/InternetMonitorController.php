<?php

namespace App\Http\Controllers;

use App\Models\InternetMonitor;
use App\Models\MikrotikDevice;
use App\Services\InternetSlaService;
use Illuminate\Http\Request;

class InternetMonitorController extends Controller
{
    protected $slaService;

    public function __construct(InternetSlaService $slaService)
    {
        $this->slaService = $slaService;
    }

    public function index(Request $request)
    {
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();
        $selectedDeviceId = $request->input('device_id', $devices->first()->id ?? null);

        $query = InternetMonitor::with('device');

        if ($selectedDeviceId) {
            $query->where('device_id', $selectedDeviceId);
        }

        $monitors = $query->orderBy('recorded_at', 'desc')->paginate(20)->withQueryString();

        // Latest SLA Status Summary
        $recentStats = InternetMonitor::where('recorded_at', '>=', now()->subHours(1))->get();
        $avgPing = round($recentStats->avg('ping_ms') ?? 0, 1);
        $avgLoss = round($recentStats->avg('packet_loss_pct') ?? 0, 1);
        $statusGlobal = $avgLoss > 50 ? 'CRITICAL' : ($avgLoss > 20 ? 'WARNING' : 'ONLINE');

        return view('internet.index', compact('monitors', 'devices', 'selectedDeviceId', 'avgPing', 'avgLoss', 'statusGlobal'));
    }

    public function runPing(Request $request, $deviceId)
    {
        $device = MikrotikDevice::findOrFail($deviceId);
        $res = $this->slaService->monitorInternet($device);

        return response()->json($res);
    }
}
