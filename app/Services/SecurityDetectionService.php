<?php

namespace App\Services;

use App\Models\MikrotikDevice;
use App\Models\SecurityThreat;
use Exception;
use Illuminate\Support\Facades\Log;

class SecurityDetectionService
{
    protected $api;

    public function __construct(MikrotikRouterosApi $api)
    {
        $this->api = $api;
    }

    /**
     * Inspect MikroTik router log buffer for threat patterns
     */
    public function scanThreats(MikrotikDevice $device): array
    {
        $threatsCount = 0;

        try {
            $this->api->connect($device->ip, $device->username, $device->password, $device->port, $device->api_ssl, 2);

            // Fetch router logs (filter topics=system,error,account,warning)
            $logs = $this->api->comm('/log/print', [
                '?topics' => 'system,error,critical,login',
            ]);

            $failedLogins = [];
            $unauthorizedIps = [];

            foreach ($logs as $l) {
                $message = $l['message'] ?? '';
                if (empty($message)) continue;

                // Detect Brute-force login failures
                if (str_contains(strtolower($message), 'login failure') || str_contains(strtolower($message), 'auth failed')) {
                    // Extract IP if present
                    preg_match('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $message, $matches);
                    $ip = $matches[0] ?? 'Unknown';

                    if (!isset($failedLogins[$ip])) {
                        $failedLogins[$ip] = 0;
                    }
                    $failedLogins[$ip]++;
                }
            }

            // Flag suspicious login spikes
            foreach ($failedLogins as $ip => $count) {
                if ($count >= 3) {
                    $severity = $count >= 10 ? 'CRITICAL' : ($count >= 5 ? 'HIGH' : 'MEDIUM');

                    // Check if already logged recently
                    $existing = SecurityThreat::where('device_id', $device->id)
                        ->where('source_ip', $ip)
                        ->where('created_at', '>=', now()->subHours(1))
                        ->first();

                    if (!$existing) {
                        SecurityThreat::create([
                            'device_id'    => $device->id,
                            'threat_type'  => 'Potential Brute Force Login',
                            'severity'     => $severity,
                            'source_ip'    => $ip,
                            'description'  => "Terdeteksi {$count} percobann login gagal dari IP {$ip} pada router {$device->name}.",
                            'indicators'   => ['failed_attempts' => $count, 'last_seen_log' => now()->toIso8601String()],
                            'status'       => 'UNREVIEWED',
                            'action_taken' => 'Rekomendasi: Tambahkan IP ke Blacklist Address List.',
                        ]);
                        $threatsCount++;
                    }
                }
            }

            // Inspect Firewall drop spikes if active
            $firewallFilter = $this->api->comm('/ip/firewall/filter/print', [
                '?action' => 'drop',
            ]);

            foreach ($firewallFilter as $rule) {
                $bytes = (int) ($rule['bytes'] ?? 0);
                $packets = (int) ($rule['packets'] ?? 0);

                if ($packets > 5000) {
                    SecurityThreat::create([
                        'device_id'    => $device->id,
                        'threat_type'  => 'Firewall Drop Spike (Potential Scan / Attack)',
                        'severity'     => 'HIGH',
                        'source_ip'    => null,
                        'description'  => "Spike filter drop terdeteksi: {$packets} paket ({$bytes} bytes) didrop oleh rule firewall.",
                        'indicators'   => ['drop_rule_id' => $rule['.id'] ?? '', 'packets' => $packets, 'bytes' => $bytes],
                        'status'       => 'UNREVIEWED',
                        'action_taken' => 'Rekomendasi: Tinjau traffic log dan rule drop firewall.',
                    ]);
                    $threatsCount++;
                }
            }

            $this->api->disconnect();

            return [
                'success' => true,
                'count'   => $threatsCount,
            ];
        } catch (Exception $e) {
            Log::error("Security Threat Scan Error [{$device->name}]: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'count'   => 0,
            ];
        }
    }
}
