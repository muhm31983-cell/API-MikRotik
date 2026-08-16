<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Incident;
use App\Models\MikrotikDevice;
use App\Models\NetworkEvent;
use Illuminate\Support\Str;

class AlertEngineService
{
    /**
     * Evaluate rules for a device and generate alerts & incidents
     */
    public function evaluateRules(MikrotikDevice $device): int
    {
        $rules = AlertRule::where('is_active', true)->get();
        $alertsCreated = 0;

        foreach ($rules as $rule) {
            $triggered = false;
            $currentValue = 0;
            $message = '';

            switch ($rule->metric_type) {
                case 'cpu':
                    $currentValue = $device->cpu_load;
                    $triggered = $this->compareValues($currentValue, $rule->operator, $rule->threshold_value);
                    $message = "CPU Usage pada router {$device->name} mencapai {$currentValue}% (Threshold: {$rule->threshold_value}%).";
                    break;

                case 'memory':
                    $currentValue = $device->memory_usage;
                    $triggered = $this->compareValues($currentValue, $rule->operator, $rule->threshold_value);
                    $message = "Memory Usage pada router {$device->name} mencapai {$currentValue}% (Threshold: {$rule->threshold_value}%).";
                    break;

                case 'disk':
                    $currentValue = $device->disk_usage;
                    $triggered = $this->compareValues($currentValue, $rule->operator, $rule->threshold_value);
                    $message = "Disk Storage Usage pada router {$device->name} mencapai {$currentValue}% (Threshold: {$rule->threshold_value}%).";
                    break;

                case 'device_offline':
                    $triggered = ($device->status === 'OFFLINE');
                    $message = "Router MikroTik {$device->name} ({$device->ip}) dalam kondisi OFFLINE / Unreachable.";
                    break;

                case 'interface_down':
                    $downCount = $device->interfaces()->where('status', 'DOWN')->count();
                    $triggered = ($downCount > 0);
                    $message = "Terdapat {$downCount} interface DOWN pada router {$device->name}.";
                    break;
            }

            if ($triggered) {
                // Prevent duplicate OPEN alert for same device & rule within last 10 mins
                $existing = Alert::where('device_id', $device->id)
                    ->where('rule_id', $rule->id)
                    ->where('status', 'OPEN')
                    ->where('created_at', '>=', now()->subMinutes(10))
                    ->first();

                if (!$existing) {
                    $alert = Alert::create([
                        'device_id' => $device->id,
                        'rule_id'   => $rule->id,
                        'severity'  => $rule->severity,
                        'title'     => "[{$rule->severity}] " . $rule->name,
                        'message'   => $message,
                        'status'    => 'OPEN',
                    ]);

                    $alertsCreated++;

                    // Create Incident for HIGH / CRITICAL alerts
                    if (in_array($rule->severity, ['HIGH', 'CRITICAL'])) {
                        $incCode = 'INC-' . date('Ymd') . '-' . strtoupper(Str::random(4));
                        Incident::create([
                            'incident_code' => $incCode,
                            'device_id'     => $device->id,
                            'title'         => $alert->title,
                            'description'   => $message,
                            'severity'      => $rule->severity,
                            'status'        => 'OPEN',
                            'detected_at'   => now(),
                            'root_cause'    => 'Deteksi otomatis Rule Engine: ' . $rule->name,
                        ]);
                    }

                    // Create Network Event Log
                    NetworkEvent::create([
                        'device_id'          => $device->id,
                        'event_type'         => $rule->metric_type,
                        'severity'           => $rule->severity,
                        'description'        => $message,
                        'possible_cause'     => 'Beban kerja tinggi atau gangguan koneksi fisik.',
                        'recommended_action' => 'Periksa penggunaan resource dan kabel antarmuka router.',
                        'recorded_at'        => now(),
                    ]);
                }
            }
        }

        return $alertsCreated;
    }

    protected function compareValues(float $val, string $op, float $threshold): bool
    {
        switch ($op) {
            case '>':  return $val > $threshold;
            case '>=': return $val >= $threshold;
            case '<':  return $val < $threshold;
            case '<=': return $val <= $threshold;
            case '==': return $val == $threshold;
            case '!=': return $val != $threshold;
            default:   return false;
        }
    }
}
