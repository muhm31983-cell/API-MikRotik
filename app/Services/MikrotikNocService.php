<?php

namespace App\Services;

use App\Models\Interface as NetworkInterfaceModel;
use App\Models\MikrotikDevice;
use App\Models\NetworkInterface;
use App\Models\SystemMetric;
use App\Models\TrafficLog;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class MikrotikNocService
{
    protected $api;

    public function __construct(MikrotikRouterosApi $api)
    {
        $this->api = $api;
    }

    /**
     * Connect to a specific MikrotikDevice instance
     */
    public function connectDevice(MikrotikDevice $device, int $timeout = 2): bool
    {
        return $this->api->connect(
            $device->ip,
            $device->username,
            $device->password,
            $device->port,
            $device->api_ssl,
            $timeout
        );
    }

    /**
     * Poll system resources and metrics for a device
     */
    public function pollDeviceMetrics(MikrotikDevice $device): array
    {
        try {
            $this->connectDevice($device, 2);

            // 1. System Resource
            $resource = $this->api->comm('/system/resource/print');
            $identity = $this->api->comm('/system/identity/print');
            $health = $this->api->comm('/system/health/print');

            $resData = $resource[0] ?? [];
            $identityName = $identity[0]['name'] ?? $device->name;

            $cpuLoad = isset($resData['cpu-load']) ? (float) $resData['cpu-load'] : 0;
            
            $freeMem = isset($resData['free-memory']) ? (float) $resData['free-memory'] : 1;
            $totalMem = isset($resData['total-memory']) ? (float) $resData['total-memory'] : 1;
            $memUsage = round((($totalMem - $freeMem) / $totalMem) * 100, 2);

            $freeHdd = isset($resData['free-hdd-space']) ? (float) $resData['free-hdd-space'] : 1;
            $totalHdd = isset($resData['total-hdd-space']) ? (float) $resData['total-hdd-space'] : 1;
            $diskUsage = round((($totalHdd - $freeHdd) / $totalHdd) * 100, 2);

            $temp = null;
            if (!empty($health)) {
                foreach ($health as $h) {
                    if (isset($h['name']) && str_contains(strtolower($h['name']), 'temperature')) {
                        $temp = (float) ($h['value'] ?? 0);
                        break;
                    }
                }
            }

            // Determine status badge
            $status = 'ONLINE';
            if ($cpuLoad > 90 || $memUsage > 95 || $diskUsage > 95) {
                $status = 'CRITICAL';
            } elseif ($cpuLoad > 75 || $memUsage > 85 || $diskUsage > 85) {
                $status = 'WARNING';
            }

            // Update Device Record
            $device->update([
                'name'             => $identityName,
                'status'           => $status,
                'cpu_load'         => $cpuLoad,
                'memory_usage'     => $memUsage,
                'disk_usage'       => $diskUsage,
                'temperature'      => $temp,
                'uptime'           => $resData['uptime'] ?? '-',
                'routeros_version' => $resData['version'] ?? '-',
                'board_name'       => $resData['board-name'] ?? '-',
                'model'            => $resData['architecture-name'] ?? '-',
                'last_seen'        => now(),
            ]);

            // Save Timeseries Metric Log
            SystemMetric::create([
                'device_id'    => $device->id,
                'cpu_load'     => $cpuLoad,
                'memory_usage' => $memUsage,
                'disk_usage'   => $diskUsage,
                'temperature'  => $temp,
                'recorded_at'  => now(),
            ]);

            // 2. Poll Interfaces
            $interfacesData = $this->api->comm('/interface/print');
            foreach ($interfacesData as $iface) {
                if (isset($iface['name'])) {
                    $ifName = $iface['name'];
                    $isRun = isset($iface['running']) && ($iface['running'] === 'true' || $iface['running'] === true);
                    $isDisabled = isset($iface['disabled']) && ($iface['disabled'] === 'true' || $iface['disabled'] === true);
                    $ifStatus = ($isRun && !$isDisabled) ? 'UP' : 'DOWN';

                    $existingIface = NetworkInterface::updateOrCreate(
                        [
                            'device_id' => $device->id,
                            'name'      => $ifName,
                        ],
                        [
                            'type'        => $iface['type'] ?? 'ethernet',
                            'mac_address' => $iface['mac-address'] ?? null,
                            'status'      => $ifStatus,
                            'rx_byte'     => isset($iface['rx-byte']) ? (int) $iface['rx-byte'] : 0,
                            'tx_byte'     => isset($iface['tx-byte']) ? (int) $iface['tx-byte'] : 0,
                            'rx_packet'   => isset($iface['rx-packet']) ? (int) $iface['rx-packet'] : 0,
                            'tx_packet'   => isset($iface['tx-packet']) ? (int) $iface['tx-packet'] : 0,
                            'rx_error'    => isset($iface['rx-error']) ? (int) $iface['rx-error'] : 0,
                            'tx_error'    => isset($iface['tx-error']) ? (int) $iface['tx-error'] : 0,
                        ]
                    );

                    // Compute Traffic rate delta
                    $prevLog = TrafficLog::where('device_id', $device->id)
                        ->where('interface_name', $ifName)
                        ->orderBy('recorded_at', 'desc')
                        ->first();

                    $rxBps = 0;
                    $txBps = 0;
                    if ($prevLog) {
                        $seconds = max(1, now()->diffInSeconds(Carbon::parse($prevLog->recorded_at)));
                        $rxDiff = max(0, ((int) ($iface['rx-byte'] ?? 0)) - $prevLog->rx_bps); // store bytes temporarily
                        $txDiff = max(0, ((int) ($iface['tx-byte'] ?? 0)) - $prevLog->tx_bps);
                        $rxBps = (int) (($rxDiff * 8) / $seconds);
                        $txBps = (int) (($txDiff * 8) / $seconds);
                    }

                    TrafficLog::create([
                        'device_id'      => $device->id,
                        'interface_name' => $ifName,
                        'rx_bps'         => isset($iface['rx-byte']) ? (int) $iface['rx-byte'] : 0,
                        'tx_bps'         => isset($iface['tx-byte']) ? (int) $iface['tx-byte'] : 0,
                        'recorded_at'    => now(),
                    ]);
                }
            }

            $this->api->disconnect();

            return [
                'success' => true,
                'status'  => $status,
                'metrics' => [
                    'cpu'    => $cpuLoad,
                    'memory' => $memUsage,
                    'disk'   => $diskUsage,
                ]
            ];
        } catch (Exception $e) {
            Log::error("MikroTik Poll Failed [{$device->name}]: " . $e->getMessage());

            $device->update([
                'status'    => 'OFFLINE',
                'last_seen' => now(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Fetch active clients (DHCP, ARP, Hotspot, Wireless, PPP)
     */
    public function getActiveClients(MikrotikDevice $device): array
    {
        try {
            $this->connectDevice($device, 2);

            $dhcpLeases = $this->api->comm('/ip/dhcp-server/lease/print');
            $arpTable = $this->api->comm('/ip/arp/print');
            $hotspotActive = $this->api->comm('/ip/hotspot/active/print');
            $pppActive = $this->api->comm('/ppp/active/print');

            $this->api->disconnect();

            return [
                'dhcp_count'    => count($dhcpLeases),
                'arp_count'     => count($arpTable),
                'hotspot_count' => count($hotspotActive),
                'ppp_count'     => count($pppActive),
                'total_clients' => count($dhcpLeases) + count($hotspotActive) + count($pppActive),
                'dhcp'          => $dhcpLeases,
                'hotspot'       => $hotspotActive,
                'ppp'           => $pppActive,
            ];
        } catch (Exception $e) {
            return [
                'dhcp_count'    => 0,
                'arp_count'     => 0,
                'hotspot_count' => 0,
                'ppp_count'     => 0,
                'total_clients' => 0,
                'dhcp'          => [],
                'hotspot'       => [],
                'ppp'           => [],
            ];
        }

    }

    /**
     * Get neighboring devices using MNDP/LLDP (/ip/neighbor/print)
     */
    public function getNeighbors(MikrotikDevice $device): array
    {
        try {
            $this->connectDevice($device, 2);
            $neighbors = $this->api->comm('/ip/neighbor/print');
            $this->api->disconnect();

            $formatted = [];
            foreach ($neighbors as $n) {
                $ip = $n['address'] ?? '';
                if (!empty($ip)) {
                    $formatted[] = [
                        'ip'          => $ip,
                        'mac_address' => $n['mac-address'] ?? '',
                        'identity'    => $n['identity'] ?? 'MikroTik Neighbor',
                        'board'       => $n['board'] ?? $n['platform'] ?? 'RouterBOARD',
                        'version'     => $n['version'] ?? '',
                        'interface'   => $n['interface'] ?? '',
                    ];
                }
            }

            return [
                'success' => true,
                'data'    => $formatted,
            ];
        } catch (Exception $e) {
            Log::error("Failed to fetch neighbors for device [{$device->name}]: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data'    => [],
            ];
        }
    }
}
