<?php

namespace App\Http\Controllers;

use App\Models\MikrotikDevice;
use App\Models\NetworkInterface;
use App\Models\TrafficLog;
use Illuminate\Http\Request;

class TrafficController extends Controller
{
    public function index(Request $request)
    {
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();
        $selectedDeviceId = $request->input('device_id', $devices->first()->id ?? null);

        $selectedDevice = $selectedDeviceId ? MikrotikDevice::find($selectedDeviceId) : null;
        $interfaces = $selectedDevice ? $selectedDevice->interfaces : collect();

        $selectedIface = $request->input('interface', $interfaces->first()->name ?? 'ether1');

        $trafficLogs = [];
        if ($selectedDeviceId) {
            $trafficLogs = TrafficLog::where('device_id', $selectedDeviceId)
                ->where('interface_name', $selectedIface)
                ->orderBy('recorded_at', 'desc')
                ->take(30)
                ->get()
                ->reverse();
        }

        $chartLabels = [];
        $chartRxData = [];
        $chartTxData = [];

        foreach ($trafficLogs as $log) {
            $chartLabels[] = $log->recorded_at->format('H:i:s');
            // convert Bps to Mbps
            $chartRxData[] = round(($log->rx_bps * 8) / 1000000, 2);
            $chartTxData[] = round(($log->tx_bps * 8) / 1000000, 2);
        }

        return view('traffic.index', compact(
            'devices',
            'selectedDeviceId',
            'selectedDevice',
            'interfaces',
            'selectedIface',
            'chartLabels',
            'chartRxData',
            'chartTxData'
        ));
    }
}
