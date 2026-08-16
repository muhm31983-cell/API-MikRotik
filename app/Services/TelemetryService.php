<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\InternetMonitor;
use App\Models\MikrotikDevice;
use App\Models\NetworkInterface;
use App\Models\SystemMetric;

/**
 * TelemetryService
 *
 * Mengumpulkan, menghitung baseline, dan menormalisasi data telemetry
 * dari database monitoring sebelum dikirim ke Gemini AI.
 */
class TelemetryService
{
    /**
     * Kumpulkan seluruh telemetry yang sudah dinormalisasi untuk sebuah device.
     */
    public function buildNormalizedSnapshot(MikrotikDevice $device): array
    {
        // --- Current Metrics ---
        $cpu    = (float) $device->cpu_load;
        $ram    = (float) $device->memory_usage;
        $disk   = (float) $device->disk_usage;
        $uptime = $device->uptime ?? 'unknown';

        // --- SLA/Internet ---
        $latestSla = InternetMonitor::where('device_id', $device->id)
            ->orderBy('recorded_at', 'desc')
            ->first();

        $latencyMs   = $latestSla ? (float) $latestSla->ping_ms       : 0;
        $packetLoss  = $latestSla ? (float) $latestSla->packet_loss_pct : 0;
        $slaStatus   = $latestSla ? $latestSla->status                  : 'UNKNOWN';

        // Last 10 SLA records for trending
        $slaHistory = InternetMonitor::where('device_id', $device->id)
            ->orderBy('recorded_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'time'        => $r->recorded_at?->format('H:i'),
                'ping_ms'     => (float) $r->ping_ms,
                'packet_loss' => (float) $r->packet_loss_pct,
                'status'      => $r->status,
            ])
            ->toArray();

        // --- Baseline (avg last 60 records for system metrics) ---
        $metrics = SystemMetric::where('device_id', $device->id)
            ->orderBy('recorded_at', 'desc')
            ->limit(60)
            ->get();

        $baseline = [
            'cpu_avg'  => round($metrics->avg('cpu_load')    ?? 0, 1),
            'cpu_max'  => round($metrics->max('cpu_load')    ?? 0, 1),
            'ram_avg'  => round($metrics->avg('memory_usage') ?? 0, 1),
            'ram_max'  => round($metrics->max('memory_usage') ?? 0, 1),
            'disk_avg' => round($metrics->avg('disk_usage')  ?? 0, 1),
        ];

        // SLA baseline (avg last 60 SLA)
        $slaMetrics = InternetMonitor::where('device_id', $device->id)
            ->orderBy('recorded_at', 'desc')
            ->limit(60)
            ->get();

        $baseline['latency_avg']       = round($slaMetrics->avg('ping_ms')         ?? 0, 1);
        $baseline['latency_max']       = round($slaMetrics->max('ping_ms')         ?? 0, 1);
        $baseline['packet_loss_avg']   = round($slaMetrics->avg('packet_loss_pct') ?? 0, 2);

        // --- Recent System Metrics (last 5) ---
        $recentMetrics = $metrics->take(5)->map(fn($r) => [
            'time'   => $r->recorded_at?->format('H:i'),
            'cpu'    => (float) $r->cpu_load,
            'ram'    => (float) $r->memory_usage,
            'disk'   => (float) $r->disk_usage,
        ])->toArray();

        // --- Interfaces ---
        $interfaces = $device->interfaces()->get()->map(fn($iface) => [
            'name'    => $iface->name,
            'status'  => $iface->status,
            'rx_mbps' => round(($iface->rx_bps ?? 0) / 1_000_000, 2),
            'tx_mbps' => round(($iface->tx_bps ?? 0) / 1_000_000, 2),
            'comment' => $iface->comment ?? '',
        ])->toArray();

        $downInterfaces = array_filter($interfaces, fn($i) => $i['status'] === 'DOWN');

        // --- Alerts ---
        $openAlerts = Alert::where('device_id', $device->id)
            ->where('status', 'OPEN')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($a) => [
                'type'      => $a->alert_type ?? $a->type ?? 'UNKNOWN',
                'message'   => $a->message,
                'severity'  => $a->severity,
                'created'   => $a->created_at?->diffForHumans(),
            ])->toArray();

        // --- Anomaly Flags ---
        $anomalies = [];
        if ($cpu  > ($baseline['cpu_avg']  + 30)) $anomalies[] = "CPU jauh di atas baseline ({$cpu}% vs avg {$baseline['cpu_avg']}%)";
        if ($ram  > ($baseline['ram_avg']  + 20)) $anomalies[] = "RAM jauh di atas baseline ({$ram}% vs avg {$baseline['ram_avg']}%)";
        if ($latencyMs   > ($baseline['latency_avg']     + 50)) $anomalies[] = "Latency melonjak ({$latencyMs}ms vs avg {$baseline['latency_avg']}ms)";
        if ($packetLoss  > ($baseline['packet_loss_avg'] + 3))  $anomalies[] = "Packet loss meningkat ({$packetLoss}% vs avg {$baseline['packet_loss_avg']}%)";
        if (!empty($downInterfaces))                            $anomalies[] = count($downInterfaces) . " interface berstatus DOWN";

        return [
            'device' => [
                'id'       => $device->id,
                'name'     => $device->name,
                'ip'       => $device->ip,
                'location' => $device->location,
                'model'    => $device->model,
                'version'  => $device->routeros_version,
                'uptime'   => $uptime,
                'status'   => $device->status,
            ],
            'current' => [
                'cpu_pct'     => $cpu,
                'ram_pct'     => $ram,
                'disk_pct'    => $disk,
                'latency_ms'  => $latencyMs,
                'packet_loss' => $packetLoss,
                'sla_status'  => $slaStatus,
            ],
            'baseline' => $baseline,
            'interfaces' => array_values($interfaces),
            'down_interfaces' => array_values($downInterfaces),
            'recent_metrics'  => $recentMetrics,
            'sla_history'     => $slaHistory,
            'open_alerts'     => $openAlerts,
            'anomaly_flags'   => $anomalies,
            'snapshot_time'   => now()->toIso8601String(),
        ];
    }
}
