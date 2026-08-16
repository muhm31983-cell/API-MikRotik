<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class MikrotikDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'ip',
        'port',
        'username',
        'password',
        'encrypted_password',
        'api_ssl',
        'location',
        'status',
        'cpu_load',
        'memory_usage',
        'disk_usage',
        'temperature',
        'uptime',
        'routeros_version',
        'model',
        'board_name',
        'last_seen',
    ];

    protected $casts = [
        'api_ssl'      => 'boolean',
        'cpu_load'     => 'float',
        'memory_usage' => 'float',
        'disk_usage'   => 'float',
        'temperature'  => 'float',
        'last_seen'    => 'datetime',
    ];

    public function getPasswordAttribute()
    {
        try {
            return $this->encrypted_password ? Crypt::decryptString($this->encrypted_password) : '';
        } catch (\Exception $e) {
            return '';
        }
    }

    public function setPasswordAttribute($value)
    {
        if (!empty($value)) {
            $this->attributes['encrypted_password'] = Crypt::encryptString($value);
        }
    }

    public function interfaces()
    {
        return $this->hasMany(NetworkInterface::class, 'device_id');
    }

    public function trafficLogs()
    {
        return $this->hasMany(TrafficLog::class, 'device_id');
    }

    public function systemMetrics()
    {
        return $this->hasMany(SystemMetric::class, 'device_id');
    }

    public function internetMonitors()
    {
        return $this->hasMany(InternetMonitor::class, 'device_id');
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class, 'device_id');
    }

    public function incidents()
    {
        return $this->hasMany(Incident::class, 'device_id');
    }

    public function backups()
    {
        return $this->hasMany(ConfigurationBackup::class, 'device_id');
    }
}
