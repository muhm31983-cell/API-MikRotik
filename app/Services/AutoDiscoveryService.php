<?php

namespace App\Services;

use App\Models\AutoDiscovery;
use Exception;

class AutoDiscoveryService
{
    /**
     * Scan an IP range safely for MikroTik API sockets
     */
    public function discoverIpRange(string $ipRange): array
    {
        $ips = $this->parseIpRange($ipRange);
        $discovered = [];

        foreach ($ips as $ip) {
            // Quick socket probe on port 8728 with 0.3s timeout
            $socket = @fsockopen($ip, 8728, $errno, $errstr, 0.3);
            if ($socket) {
                @fclose($socket);
                $discovered[] = [
                    'ip'               => $ip,
                    'port'             => 8728,
                    'status'           => 'OPEN',
                    'identity'         => "MikroTik-Device-{$ip}",
                    'model'            => 'RouterBOARD',
                    'routeros_version' => 'v7.x / v6.x',
                ];
            }
        }

        $record = AutoDiscovery::create([
            'ip_range'         => $ipRange,
            'status'           => 'COMPLETED',
            'results_json'     => $discovered,
            'discovered_count' => count($discovered),
            'run_by'           => auth()->id(),
        ]);

        return [
            'success'          => true,
            'discovered_count' => count($discovered),
            'results'          => $discovered,
            'record'           => $record,
        ];
    }

    protected function parseIpRange(string $range): array
    {
        $ips = [];
        if (str_contains($range, '-')) {
            $parts = explode('-', $range);
            $startIp = trim($parts[0]);
            $endIp = trim($parts[1]);

            $startLong = ip2long($startIp);
            $endLong = ip2long($endIp);

            if ($startLong && $endLong && $startLong <= $endLong) {
                // Cap scan at 254 IPs max for security & performance
                $count = 0;
                for ($i = $startLong; $i <= $endLong && $count < 254; $i++) {
                    $ips[] = long2ip($i);
                    $count++;
                }
            }
        } elseif (filter_var($range, FILTER_VALIDATE_IP)) {
            $ips[] = $range;
        }

        return $ips;
    }
}
