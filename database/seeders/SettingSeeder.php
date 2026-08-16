<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaultSettings = [
            'company_name'         => 'PT. Solusi Teknologi Nusantara',
            'company_address'      => 'Jl. Merdeka No. 100, Jakarta Pusat, DKI Jakarta',
            'company_logo'         => '',
            'jam_masuk'            => '08:00',
            'jam_pulang'           => '17:00',
            'batas_keterlambatan'  => '08:00',
            'sync_interval'        => '1',
            'mikrotik_ip'          => '192.168.34.1',
            'mikrotik_port'        => '8728',
            'mikrotik_user'        => 'noc-api',
            'mikrotik_password'    => '123',
            'mikrotik_ssl'         => '0',
            'timezone'             => 'Asia/Jakarta',
        ];

        foreach ($defaultSettings as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
