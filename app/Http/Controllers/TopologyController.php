<?php

namespace App\Http\Controllers;

use App\Models\MikrotikDevice;
use App\Services\MikrotikNocService;
use Illuminate\Http\Request;

class TopologyController extends Controller
{
    protected $nocService;

    public function __construct(MikrotikNocService $nocService)
    {
        $this->nocService = $nocService;
    }

    public function index()
    {
        $devices = MikrotikDevice::with('interfaces')->get();
        return view('topology.index', compact('devices'));
    }

    /**
     * Real-time API: Build topology data from all registered devices.
     * Reads interface comments, VLANs, neighbors, DHCP leases to auto-generate topology.
     */
    public function getTopologyData()
    {
        $devices = MikrotikDevice::all();
        $nodes = [];
        $edges = [];
        $vlans = [];
        $deviceSnapshots = [];

        // Static top-level nodes
        $nodes[] = [
            'id'     => 'internet',
            'label'  => 'Public Internet (ISP)',
            'type'   => 'cloud',
            'status' => 'ONLINE',
            'icon'   => 'cloud',
            'tier'   => 0,
            'info'   => 'Gateway ke internet publik',
        ];

        $nodes[] = [
            'id'     => 'modem',
            'label'  => 'Modem / ONT',
            'type'   => 'modem',
            'status' => 'ONLINE',
            'icon'   => 'modem',
            'tier'   => 1,
            'info'   => 'Fiber / WAN Uplink',
        ];

        $edges[] = [
            'from'  => 'internet',
            'to'    => 'modem',
            'label' => 'WAN',
            'type'  => 'fiber',
        ];

        // Fetch topology snapshot for each device
        foreach ($devices as $device) {
            $snapshot = $this->nocService->getTopologySnapshot($device);
            $deviceSnapshots[] = $snapshot;

            $deviceNodeId = 'device_' . $device->id;

            // Add router node
            $nodes[] = [
                'id'              => $deviceNodeId,
                'label'           => $snapshot['device_name'],
                'type'            => 'router',
                'status'          => $snapshot['device_status'] ?? $device->status,
                'icon'            => 'router',
                'tier'            => 2,
                'ip'              => $device->ip,
                'cpu'             => $snapshot['cpu_load'],
                'memory'          => $snapshot['memory_usage'],
                'uptime'          => $snapshot['uptime'],
                'board'           => $snapshot['board_name'],
                'version'         => $snapshot['routeros_version'],
                'interface_count' => count($snapshot['interfaces']),
                'vlan_count'      => count($snapshot['vlans']),
                'neighbor_count'  => count($snapshot['neighbors']),
                'dhcp_count'      => count($snapshot['dhcp_leases']),
            ];

            // Connect router to modem (first device is primary gateway)
            $edges[] = [
                'from'  => 'modem',
                'to'    => $deviceNodeId,
                'label' => 'ether1 (WAN)',
                'type'  => 'ethernet',
            ];

            // Process interfaces with comments to build topology
            $commentNodeCounter = 0;
            foreach ($snapshot['interfaces'] as $iface) {
                $comment = strtolower(trim($iface['comment'] ?? ''));
                if (empty($comment)) continue;

                // Parse comment to determine device type
                $connectedType = $this->parseCommentType($comment);
                $commentNodeCounter++;
                $nodeId = $deviceNodeId . '_if_' . $commentNodeCounter;

                // Determine node icon and label from comment
                $nodeLabel = ucfirst(trim($iface['comment']));

                $nodes[] = [
                    'id'        => $nodeId,
                    'label'     => $nodeLabel,
                    'type'      => $connectedType,
                    'status'    => $iface['status'],
                    'icon'      => $connectedType,
                    'tier'      => $connectedType === 'router' ? 2 : ($connectedType === 'switch' ? 3 : 4),
                    'interface' => $iface['name'],
                    'mac'       => $iface['mac_address'],
                    'parent_device' => $deviceNodeId,
                ];

                $edges[] = [
                    'from'    => $deviceNodeId,
                    'to'      => $nodeId,
                    'label'   => $iface['name'],
                    'type'    => $iface['type'] ?? 'ethernet',
                    'status'  => $iface['status'],
                    'rx_byte' => $iface['rx_byte'] ?? 0,
                    'tx_byte' => $iface['tx_byte'] ?? 0,
                ];
            }

            // Process VLANs as zones/rooms
            foreach ($snapshot['vlans'] as $vlan) {
                $vlanId = 'vlan_' . $deviceNodeId . '_' . $vlan['vlan_id'];
                $vlans[] = [
                    'id'         => $vlanId,
                    'vlan_id'    => $vlan['vlan_id'],
                    'name'       => $vlan['name'],
                    'comment'    => $vlan['comment'],
                    'interface'  => $vlan['interface'],
                    'device_id'  => $deviceNodeId,
                    'disabled'   => $vlan['disabled'],
                    'label'      => !empty($vlan['comment']) ? $vlan['comment'] : ('VLAN ' . $vlan['vlan_id'] . ' - ' . $vlan['name']),
                ];

                // Create a node for the VLAN zone
                $nodes[] = [
                    'id'      => $vlanId,
                    'label'   => !empty($vlan['comment']) ? $vlan['comment'] : ('VLAN ' . $vlan['vlan_id']),
                    'type'    => 'vlan',
                    'status'  => $vlan['disabled'] ? 'DOWN' : 'UP',
                    'icon'    => 'vlan',
                    'tier'    => 3,
                    'vlan_id' => $vlan['vlan_id'],
                ];

                $edges[] = [
                    'from'  => $deviceNodeId,
                    'to'    => $vlanId,
                    'label' => $vlan['name'] . ' (ID:' . $vlan['vlan_id'] . ')',
                    'type'  => 'vlan',
                ];
            }

            // Process MNDP/LLDP neighbors
            foreach ($snapshot['neighbors'] as $neighbor) {
                $neighborId = 'neighbor_' . md5($neighbor['mac_address'] . $neighbor['identity']);

                // Check if this neighbor is already a registered device
                $existingDevice = $devices->first(function ($d) use ($neighbor) {
                    return $d->ip === $neighbor['ip'];
                });

                if (!$existingDevice) {
                    $neighborType = $this->detectDeviceType($neighbor['identity'], $neighbor['platform'], $neighbor['system_description']);

                    $nodes[] = [
                        'id'       => $neighborId,
                        'label'    => $neighbor['identity'],
                        'type'     => $neighborType,
                        'status'   => 'ONLINE',
                        'icon'     => $neighborType,
                        'tier'     => 3,
                        'ip'       => $neighbor['ip'],
                        'platform' => $neighbor['platform'],
                        'version'  => $neighbor['version'],
                        'mac'      => $neighbor['mac_address'],
                    ];

                    $edges[] = [
                        'from'  => $deviceNodeId,
                        'to'    => $neighborId,
                        'label' => $neighbor['interface'] . ' (MNDP)',
                        'type'  => 'neighbor',
                    ];
                }
            }

            // Aggregate DHCP client count per interface
            $dhcpByServer = [];
            foreach ($snapshot['dhcp_leases'] as $lease) {
                $server = $lease['server'] ?: 'default';
                if (!isset($dhcpByServer[$server])) {
                    $dhcpByServer[$server] = ['total' => 0, 'active' => 0];
                }
                $dhcpByServer[$server]['total']++;
                if ($lease['active']) {
                    $dhcpByServer[$server]['active']++;
                }
            }

            // Create client pool nodes grouped by DHCP server
            foreach ($dhcpByServer as $server => $counts) {
                if ($counts['active'] > 0) {
                    $clientPoolId = $deviceNodeId . '_clients_' . md5($server);
                    $nodes[] = [
                        'id'            => $clientPoolId,
                        'label'         => "Clients ({$counts['active']} aktif)",
                        'type'          => 'clients',
                        'status'        => 'ONLINE',
                        'icon'          => 'clients',
                        'tier'          => 5,
                        'active_count'  => $counts['active'],
                        'total_count'   => $counts['total'],
                        'dhcp_server'   => $server,
                    ];

                    $edges[] = [
                        'from'  => $deviceNodeId,
                        'to'    => $clientPoolId,
                        'label' => "DHCP: {$server}",
                        'type'  => 'dhcp',
                    ];
                }
            }

            // Add wireless clients as a node group
            if (!empty($snapshot['wireless_clients'])) {
                $wifiClientId = $deviceNodeId . '_wifi_clients';
                $nodes[] = [
                    'id'           => $wifiClientId,
                    'label'        => 'WiFi Clients (' . count($snapshot['wireless_clients']) . ')',
                    'type'         => 'wifi_clients',
                    'status'       => 'ONLINE',
                    'icon'         => 'wifi',
                    'tier'         => 5,
                    'client_count' => count($snapshot['wireless_clients']),
                ];

                $edges[] = [
                    'from'  => $deviceNodeId,
                    'to'    => $wifiClientId,
                    'label' => 'Wireless',
                    'type'  => 'wireless',
                ];
            }
        }

        return response()->json([
            'success'   => true,
            'nodes'     => $nodes,
            'edges'     => $edges,
            'vlans'     => $vlans,
            'devices'   => $deviceSnapshots,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Parse interface comment to determine connected device type.
     * Users should add comments like: "ke Switch Lantai 2", "AP Hotspot", "Server Utama"
     */
    private function parseCommentType(string $comment): string
    {
        $comment = strtolower($comment);

        if (preg_match('/router|mikrotik|gateway|rb\d|ccr|chr/i', $comment)) {
            return 'router';
        }
        if (preg_match('/switch|hub|sw\d|managed|unmanaged/i', $comment)) {
            return 'switch';
        }
        if (preg_match('/ap\s|access\s*point|wifi|wireless|hotspot|wlan/i', $comment)) {
            return 'ap';
        }
        if (preg_match('/server|nas|storage|srv/i', $comment)) {
            return 'server';
        }
        if (preg_match('/cctv|camera|ipcam|nvr|dvr/i', $comment)) {
            return 'cctv';
        }
        if (preg_match('/printer|print/i', $comment)) {
            return 'printer';
        }
        if (preg_match('/pc|komputer|desktop|workstation/i', $comment)) {
            return 'pc';
        }
        if (preg_match('/laptop|notebook/i', $comment)) {
            return 'laptop';
        }
        if (preg_match('/phone|hp|voip|sip/i', $comment)) {
            return 'phone';
        }
        if (preg_match('/wan|internet|isp|uplink|modem|ont/i', $comment)) {
            return 'modem';
        }
        if (preg_match('/tv|display|monitor|screen/i', $comment)) {
            return 'display';
        }

        return 'device';
    }

    /**
     * Detect device type from MNDP/LLDP neighbor data.
     */
    private function detectDeviceType(string $identity, string $platform, string $description): string
    {
        $combined = strtolower($identity . ' ' . $platform . ' ' . $description);

        if (preg_match('/mikrotik|routeros|rb\d|ccr|chr/i', $combined)) {
            return 'router';
        }
        if (preg_match('/switch|catalyst|aruba|prosafe|hp\s*switch/i', $combined)) {
            return 'switch';
        }
        if (preg_match('/access.?point|ap\d|unifi|ubiquiti|ruckus/i', $combined)) {
            return 'ap';
        }

        return 'router';
    }
}
