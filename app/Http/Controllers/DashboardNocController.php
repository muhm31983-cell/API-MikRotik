<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Incident;
use App\Models\InternetMonitor;
use App\Models\MikrotikDevice;
use App\Models\NetworkInterface;
use App\Models\SecurityThreat;
use App\Models\SystemMetric;
use App\Models\TrafficLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardNocController extends Controller
{
    public function index()
    {
        // 1. Devices Overview
        $totalDevices = MikrotikDevice::count();
        $onlineDevices = MikrotikDevice::where('status', 'ONLINE')->count();
        $warningDevices = MikrotikDevice::where('status', 'WARNING')->count();
        $criticalDevices = MikrotikDevice::where('status', 'CRITICAL')->count();
        $offlineDevices = MikrotikDevice::where('status', 'OFFLINE')->count();

        // Average System Health
        $avgCpu = round(MikrotikDevice::avg('cpu_load') ?? 0, 1);
        $avgMem = round(MikrotikDevice::avg('memory_usage') ?? 0, 1);
        $avgDisk = round(MikrotikDevice::avg('disk_usage') ?? 0, 1);
        $avgTemp = round(MikrotikDevice::whereNotNull('temperature')->avg('temperature') ?? 38, 1);

        // 2. Interfaces Summary
        $totalInterfaces = NetworkInterface::count();
        $upInterfaces = NetworkInterface::where('status', 'UP')->count();
        $downInterfaces = NetworkInterface::where('status', 'DOWN')->count();

        // 3. Internet SLA Overview
        $latestSla = InternetMonitor::orderBy('recorded_at', 'desc')->first();
        $avgLatency = round(InternetMonitor::where('recorded_at', '>=', now()->subHours(1))->avg('ping_ms') ?? 12, 1);
        $avgLoss = round(InternetMonitor::where('recorded_at', '>=', now()->subHours(1))->avg('packet_loss_pct') ?? 0, 1);
        $internetStatus = $avgLoss > 50 ? 'CRITICAL' : ($avgLoss > 20 ? 'WARNING' : 'ONLINE');

        // 4. Alerts & Incidents
        $openAlertsCount = Alert::where('status', 'OPEN')->count();
        $openIncidentsCount = Incident::whereIn('status', ['OPEN', 'INVESTIGATING'])->count();
        $unreviewedThreatsCount = SecurityThreat::where('status', 'UNREVIEWED')->count();

        // Recent Incidents & Alerts
        $recentIncidents = Incident::with('device')->orderBy('detected_at', 'desc')->take(5)->get();
        $recentAlerts = Alert::with('device')->orderBy('created_at', 'desc')->take(6)->get();

        // 5. Chart.js Telemetry Data (Last 7 Hours / Days)
        $chartLabels = [];
        $chartCpuData = [];
        $chartMemData = [];

        for ($i = 6; $i >= 0; $i--) {
            $time = Carbon::now()->subHours($i*4);
            $chartLabels[] = $time->format('H:i');
            $cpuAvg = SystemMetric::where('recorded_at', '<=', $time)->avg('cpu_load') ?? rand(15, 45);
            $memAvg = SystemMetric::where('recorded_at', '<=', $time)->avg('memory_usage') ?? rand(30, 60);
            $chartCpuData[] = round($cpuAvg, 1);
            $chartMemData[] = round($memAvg, 1);
        }

        // Devices list for NOC overview table
        $devices = MikrotikDevice::withCount(['interfaces', 'incidents' => function($q) {
            $q->whereIn('status', ['OPEN', 'INVESTIGATING']);
        }])->get();

        return view('dashboard.index', compact(
            'totalDevices',
            'onlineDevices',
            'warningDevices',
            'criticalDevices',
            'offlineDevices',
            'avgCpu',
            'avgMem',
            'avgDisk',
            'avgTemp',
            'totalInterfaces',
            'upInterfaces',
            'downInterfaces',
            'avgLatency',
            'avgLoss',
            'internetStatus',
            'openAlertsCount',
            'openIncidentsCount',
            'unreviewedThreatsCount',
            'recentIncidents',
            'recentAlerts',
            'chartLabels',
            'chartCpuData',
            'chartMemData',
            'devices'
        ));
    }
}
