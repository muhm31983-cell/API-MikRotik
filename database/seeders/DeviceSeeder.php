<?php

namespace Database\Seeders;

use App\Models\MikrotikDevice;
use App\Models\NetworkInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        $devices = [
            [
                'name'               => 'MikroTik API (192.168.34.4)',
                'ip'                 => '192.168.34.4',
                'port'               => 8728,
                'username'           => 'noc-api',
                'encrypted_password' => Crypt::encryptString('123'),
                'api_ssl'            => false,
                'location'           => 'MikroTik API Server',
                'status'             => 'UNKNOWN',
                'cpu_load'           => 0,
                'memory_usage'       => 0,
                'disk_usage'         => 0,
                'temperature'        => null,
                'uptime'             => null,
                'routeros_version'   => null,
                'model'              => null,
                'board_name'         => null,
                'last_seen'          => null,
            ],
            [
                'name'               => 'MikroTik Kantor Pusat (CCR1036)',
                'ip'                 => '192.168.10.1',
                'port'               => 8728,
                'username'           => 'api_absensi',
                'encrypted_password' => Crypt::encryptString('password_api_123'),
                'api_ssl'            => false,
                'location'           => 'Datacenter HQ - Rack A01',
                'status'             => 'ONLINE',
                'cpu_load'           => 14.5,
                'memory_usage'       => 42.1,
                'disk_usage'         => 18.0,
                'temperature'        => 39.5,
                'uptime'             => '45d 12h 30m',
                'routeros_version'   => '7.12.1',
                'model'              => 'CCR1036-12G-4S',
                'board_name'         => 'CCR1036',
                'last_seen'          => now(),
            ],
            [
                'name'               => 'MikroTik Cabang 1 (Bandung)',
                'ip'                 => '192.168.20.1',
                'port'               => 8728,
                'username'           => 'admin',
                'encrypted_password' => Crypt::encryptString('admin123'),
                'api_ssl'            => false,
                'location'           => 'Branch Office Bandung',
                'status'             => 'ONLINE',
                'cpu_load'           => 28.0,
                'memory_usage'       => 58.4,
                'disk_usage'         => 35.2,
                'temperature'        => 41.0,
                'uptime'             => '12d 08h 15m',
                'routeros_version'   => '7.11.2',
                'model'              => 'RB3011UiAS-RM',
                'board_name'         => 'RB3011',
                'last_seen'          => now(),
            ],
            [
                'name'               => 'MikroTik Cabang 2 (Surabaya)',
                'ip'                 => '192.168.30.1',
                'port'               => 8728,
                'username'           => 'admin',
                'encrypted_password' => Crypt::encryptString('admin123'),
                'api_ssl'            => false,
                'location'           => 'Branch Office Surabaya',
                'status'             => 'WARNING',
                'cpu_load'           => 78.5,
                'memory_usage'       => 82.1,
                'disk_usage'         => 40.0,
                'temperature'        => 45.2,
                'uptime'             => '2d 04h 10m',
                'routeros_version'   => '7.10.0',
                'model'              => 'hEX S (RB760iGS)',
                'board_name'         => 'RB760iGS',
                'last_seen'          => now(),
            ],
            [
                'name'               => 'MikroTik Gudang Logistik',
                'ip'                 => '192.168.40.1',
                'port'               => 8728,
                'username'           => 'admin',
                'encrypted_password' => Crypt::encryptString('admin123'),
                'api_ssl'            => false,
                'location'           => 'Warehouse Cikarang',
                'status'             => 'ONLINE',
                'cpu_load'           => 8.2,
                'memory_usage'       => 31.0,
                'disk_usage'         => 22.5,
                'temperature'        => 36.0,
                'uptime'             => '89d 19h 40m',
                'routeros_version'   => '6.49.10',
                'model'              => 'RB750Gr3',
                'board_name'         => 'hEX',
                'last_seen'          => now(),
            ],
        ];

        foreach ($devices as $devData) {
            $device = MikrotikDevice::updateOrCreate(
                ['ip' => $devData['ip']],
                $devData
            );

            // Add sample interfaces per device
            $ifaces = [
                ['name' => 'ether1 (WAN-ISP)', 'type' => 'ethernet', 'status' => 'UP', 'speed' => '1 Gbps', 'rx_byte' => 125000000, 'tx_byte' => 45000000],
                ['name' => 'ether2 (LAN-Core)', 'type' => 'ethernet', 'status' => 'UP', 'speed' => '1 Gbps', 'rx_byte' => 45000000, 'tx_byte' => 125000000],
                ['name' => 'ether3 (WiFi-Hotspot)', 'type' => 'ethernet', 'status' => 'UP', 'speed' => '100 Mbps', 'rx_byte' => 15000000, 'tx_byte' => 35000000],
                ['name' => 'ether4 (Server-Farm)', 'type' => 'ethernet', 'status' => 'UP', 'speed' => '1 Gbps', 'rx_byte' => 85000000, 'tx_byte' => 95000000],
                ['name' => 'ether5 (Backup-Uplink)', 'type' => 'ethernet', 'status' => 'DOWN', 'speed' => '100 Mbps', 'rx_byte' => 0, 'tx_byte' => 0],
            ];

            foreach ($ifaces as $if) {
                NetworkInterface::updateOrCreate(
                    [
                        'device_id' => $device->id,
                        'name'      => $if['name'],
                    ],
                    $if
                );
            }
        }
    }
}
