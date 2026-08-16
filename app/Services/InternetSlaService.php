<?php

namespace App\Services;

use App\Models\InternetMonitor;
use App\Models\MikrotikDevice;
use Exception;
use Illuminate\Support\Facades\Log;

class InternetSlaService
{
    protected $api;

    public function __construct(MikrotikRouterosApi $api)
    {
        $this->api = $api;
    }

    /**
     * Measure Internet SLA & Ping targets
     */
    /**
     * Measure Internet SLA & Ping targets
     */
    public function monitorInternet(MikrotikDevice $device, array $targets = ['1.1.1.1', '8.8.8.8']): array
    {
        $results = [];

        try {
            $this->api->connect($device->ip, $device->username, $device->password, $device->port, $device->api_ssl, 2);
            
            // Set dynamic socket timeout to 6 seconds for ping commands to run and stream
            $this->api->setTimeout(6);

            foreach ($targets as $target) {
                // Execute routeros /ping count=3
                $pingRes = $this->api->comm('/ping', [
                    'address' => $target,
                    'count'   => '3',
                ]);

                $sent = 0;
                $received = 0;
                $totalTime = 0.0;
                $latencies = [];

                foreach ($pingRes as $p) {
                    if (isset($p[0])) {
                        if ($p[0] === '!re') {
                            if (isset($p['sent'])) {
                                $sent = max($sent, (int) $p['sent']);
                            }
                            if (isset($p['time'])) {
                                $latency = $this->parseLatency($p['time']);
                                $latencies[] = $latency;
                                $totalTime += $latency;
                            }
                        } elseif ($p[0] === '!done') {
                            if (isset($p['sent'])) {
                                $sent = max($sent, (int) $p['sent']);
                            }
                            if (isset($p['received'])) {
                                $received = max($received, (int) $p['received']);
                            }
                        }
                    }
                }

                // Fallbacks if RouterOS does not return sent or received fields
                if ($sent === 0) {
                    $sent = 3;
                }
                if ($received === 0 && !empty($latencies)) {
                    $received = count($latencies);
                }

                $lossPct = round((($sent - $received) / $sent) * 100, 2);
                $lossPct = max(0.0, min(100.0, $lossPct)); // Bounds check
                $avgLatency = $received > 0 ? round($totalTime / $received, 2) : 999;

                $status = 'ONLINE';
                if ($lossPct >= 50 || $received === 0) {
                    $status = 'CRITICAL';
                } elseif ($lossPct >= 20 || $avgLatency > 120) {
                    $status = 'WARNING';
                }

                $mon = InternetMonitor::create([
                    'device_id'       => $device->id,
                    'target_host'     => $target,
                    'ping_ms'         => $avgLatency,
                    'packet_loss_pct' => $lossPct,
                    'status'          => $status,
                    'recorded_at'     => now(),
                ]);

                $results[] = [
                    'target'      => $target,
                    'latency_ms'  => $avgLatency,
                    'packet_loss' => $lossPct,
                    'status'      => $status,
                ];
            }

            // Restore default timeout
            $this->api->setTimeout(2);
            $this->api->disconnect();

            return [
                'success' => true,
                'data'    => $results,
            ];
        } catch (Exception $e) {
            Log::error("Internet SLA Monitor Error [{$device->name}]: " . $e->getMessage());

            // Record offline status for local target
            foreach ($targets as $target) {
                InternetMonitor::create([
                    'device_id'       => $device->id,
                    'target_host'     => $target,
                    'ping_ms'         => 999,
                    'packet_loss_pct' => 100,
                    'status'          => 'OFFLINE',
                    'recorded_at'     => now(),
                ]);
            }

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data'    => [],
            ];
        }
    }

    /**
     * Parse latency duration string from RouterOS to float milliseconds
     */
    protected function parseLatency(string $timeStr): float
    {
        $timeStr = trim($timeStr);
        if (empty($timeStr)) {
            return 0.0;
        }

        $totalMs = 0.0;

        // Check for seconds: "1s 12ms" -> 1000
        if (preg_match('/(\d+)\s*s/', $timeStr, $matches)) {
            $totalMs += (float) $matches[1] * 1000;
        }
        // Check for milliseconds: "12.5ms" -> 12.5
        if (preg_match('/(\d+(?:\.\d+)?)\s*ms/', $timeStr, $matches)) {
            $totalMs += (float) $matches[1];
        }
        // Check for microseconds: "500us" -> 0.5
        if (preg_match('/(\d+)\s*us/', $timeStr, $matches)) {
            $totalMs += (float) $matches[1] / 1000;
        }

        // Default numeric parsing
        if ($totalMs == 0.0 && is_numeric($timeStr)) {
            $totalMs = (float) $timeStr;
        }

        return $totalMs;
    }
}

