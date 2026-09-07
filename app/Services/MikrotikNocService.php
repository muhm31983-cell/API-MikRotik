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

    /**
     * Get a comprehensive topology snapshot from a device.
     * Reads interfaces (with comments), VLANs, neighbors, DHCP leases,
     * IP addresses, and wireless registrations in a single connection.
     */
    public function getTopologySnapshot(MikrotikDevice $device): array
    {
        try {
            $this->connectDevice($device, 3);
            $this->api->setTimeout(5);

            // 1. All interfaces with comments
            $interfaces = $this->api->comm('/interface/print');
            $formattedInterfaces = [];
            foreach ($interfaces as $iface) {
                if (!isset($iface['name'])) continue;
                $isRun = isset($iface['running']) && ($iface['running'] === 'true' || $iface['running'] === true);
                $isDisabled = isset($iface['disabled']) && ($iface['disabled'] === 'true' || $iface['disabled'] === true);

                $formattedInterfaces[] = [
                    'name'        => $iface['name'] ?? '',
                    'type'        => $iface['type'] ?? 'ethernet',
                    'mac_address' => $iface['mac-address'] ?? '',
                    'comment'     => $iface['comment'] ?? '',
                    'status'      => ($isRun && !$isDisabled) ? 'UP' : 'DOWN',
                    'running'     => $isRun,
                    'disabled'    => $isDisabled,
                    'rx_byte'     => (int) ($iface['rx-byte'] ?? 0),
                    'tx_byte'     => (int) ($iface['tx-byte'] ?? 0),
                ];
            }

            // 2. VLANs
            $vlans = [];
            try {
                $vlanData = $this->api->comm('/interface/vlan/print');
                foreach ($vlanData as $v) {
                    if (!isset($v['name'])) continue;
                    $vlans[] = [
                        'name'       => $v['name'] ?? '',
                        'vlan_id'    => (int) ($v['vlan-id'] ?? 0),
                        'interface'  => $v['interface'] ?? '',
                        'comment'    => $v['comment'] ?? '',
                        'disabled'   => isset($v['disabled']) && ($v['disabled'] === 'true' || $v['disabled'] === true),
                    ];
                }
            } catch (\Exception $e) {
                // VLANs may not exist on all devices
            }

            // 3. Bridges and bridge ports
            $bridges = [];
            try {
                $bridgePorts = $this->api->comm('/interface/bridge/port/print');
                foreach ($bridgePorts as $bp) {
                    if (!isset($bp['interface'])) continue;
                    $bridges[] = [
                        'interface' => $bp['interface'] ?? '',
                        'bridge'    => $bp['bridge'] ?? '',
                        'comment'   => $bp['comment'] ?? '',
                    ];
                }
            } catch (\Exception $e) {
                // Bridges may not exist
            }

            // 4. Neighbors (MNDP/LLDP/CDP)
            $neighbors = [];
            try {
                $neighborData = $this->api->comm('/ip/neighbor/print');
                foreach ($neighborData as $n) {
                    $neighbors[] = [
                        'ip'          => $n['address'] ?? $n['address4'] ?? '',
                        'mac_address' => $n['mac-address'] ?? '',
                        'identity'    => $n['identity'] ?? 'Unknown',
                        'platform'    => $n['platform'] ?? $n['board'] ?? '',
                        'version'     => $n['version'] ?? '',
                        'interface'   => $n['interface'] ?? '',
                        'system_description' => $n['system-description'] ?? '',
                    ];
                }
            } catch (\Exception $e) {
                // Neighbors might fail
            }

            // 5. DHCP leases
            $dhcpLeases = [];
            try {
                $leaseData = $this->api->comm('/ip/dhcp-server/lease/print');
                foreach ($leaseData as $l) {
                    if (!isset($l['address'])) continue;
                    $dhcpLeases[] = [
                        'address'     => $l['address'] ?? '',
                        'mac_address' => $l['mac-address'] ?? '',
                        'host_name'   => $l['host-name'] ?? '',
                        'comment'     => $l['comment'] ?? '',
                        'status'      => $l['status'] ?? 'waiting',
                        'server'      => $l['server'] ?? '',
                        'active'      => isset($l['status']) && $l['status'] === 'bound',
                    ];
                }
            } catch (\Exception $e) {
                // DHCP may not be configured
            }

            // 6. IP addresses per interface
            $ipAddresses = [];
            try {
                $ipData = $this->api->comm('/ip/address/print');
                foreach ($ipData as $ip) {
                    if (!isset($ip['address'])) continue;
                    $ipAddresses[] = [
                        'address'   => $ip['address'] ?? '',
                        'network'   => $ip['network'] ?? '',
                        'interface' => $ip['interface'] ?? '',
                        'comment'   => $ip['comment'] ?? '',
                        'disabled'  => isset($ip['disabled']) && ($ip['disabled'] === 'true' || $ip['disabled'] === true),
                    ];
                }
            } catch (\Exception $e) {
                // IP addresses might fail
            }

            // 7. Wireless registrations (if wireless interface exists)
            $wirelessClients = [];
            try {
                $wifiReg = $this->api->comm('/interface/wireless/registration-table/print');
                foreach ($wifiReg as $w) {
                    $wirelessClients[] = [
                        'mac_address' => $w['mac-address'] ?? '',
                        'interface'   => $w['interface'] ?? '',
                        'signal'      => $w['signal-strength'] ?? '',
                        'uptime'      => $w['uptime'] ?? '',
                        'tx_rate'     => $w['tx-rate'] ?? '',
                        'rx_rate'     => $w['rx-rate'] ?? '',
                    ];
                }
            } catch (\Exception $e) {
                // No wireless on this device
            }

            // 8. System identity
            $identity = '';
            try {
                $identityData = $this->api->comm('/system/identity/print');
                $identity = $identityData[0]['name'] ?? $device->name;
            } catch (\Exception $e) {
                $identity = $device->name;
            }

            $this->api->disconnect();

            return [
                'success'          => true,
                'device_id'        => $device->id,
                'device_name'      => $identity,
                'device_ip'        => $device->ip,
                'device_status'    => $device->status,
                'cpu_load'         => $device->cpu_load,
                'memory_usage'     => $device->memory_usage,
                'uptime'           => $device->uptime,
                'board_name'       => $device->board_name,
                'routeros_version' => $device->routeros_version,
                'interfaces'       => $formattedInterfaces,
                'vlans'            => $vlans,
                'bridges'          => $bridges,
                'neighbors'        => $neighbors,
                'dhcp_leases'      => $dhcpLeases,
                'ip_addresses'     => $ipAddresses,
                'wireless_clients' => $wirelessClients,
            ];
        } catch (Exception $e) {
            Log::warning("Topology snapshot failed for [{$device->name}]: " . $e->getMessage());
            return [
                'success'          => false,
                'device_id'        => $device->id,
                'device_name'      => $device->name,
                'device_ip'        => $device->ip,
                'device_status'    => 'OFFLINE',
                'cpu_load'         => 0,
                'memory_usage'     => 0,
                'uptime'           => '-',
                'board_name'       => $device->board_name ?? '-',
                'routeros_version' => $device->routeros_version ?? '-',
                'interfaces'       => [],
                'vlans'            => [],
                'bridges'          => [],
                'neighbors'        => [],
                'dhcp_leases'      => [],
                'ip_addresses'     => [],
                'wireless_clients' => [],
                'error'            => $e->getMessage(),
            ];
        }
    }
}
