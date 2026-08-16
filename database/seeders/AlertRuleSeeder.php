<?php

namespace Database\Seeders;

use App\Models\AlertRule;
use Illuminate\Database\Seeder;

class AlertRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'name'            => 'High CPU Load (> 80%)',
                'metric_type'     => 'cpu',
                'operator'        => '>',
                'threshold_value' => 80,
                'severity'        => 'HIGH',
                'is_active'       => true,
            ],
            [
                'name'            => 'Critical CPU Load (> 95%)',
                'metric_type'     => 'cpu',
                'operator'        => '>',
                'threshold_value' => 95,
                'severity'        => 'CRITICAL',
                'is_active'       => true,
            ],
            [
                'name'            => 'High Memory Usage (> 85%)',
                'metric_type'     => 'memory',
                'operator'        => '>',
                'threshold_value' => 85,
                'severity'        => 'HIGH',
                'is_active'       => true,
            ],
            [
                'name'            => 'High Storage Usage (> 90%)',
                'metric_type'     => 'disk',
                'operator'        => '>',
                'threshold_value' => 90,
                'severity'        => 'MEDIUM',
                'is_active'       => true,
            ],
            [
                'name'            => 'Interface Link DOWN',
                'metric_type'     => 'interface_down',
                'operator'        => '==',
                'threshold_value' => 1,
                'severity'        => 'CRITICAL',
                'is_active'       => true,
            ],
            [
                'name'            => 'Router Device Offline / Unreachable',
                'metric_type'     => 'device_offline',
                'operator'        => '==',
                'threshold_value' => 1,
                'severity'        => 'CRITICAL',
                'is_active'       => true,
            ],
        ];

        foreach ($rules as $rule) {
            AlertRule::updateOrCreate(['name' => $rule['name']], $rule);
        }
    }
}
