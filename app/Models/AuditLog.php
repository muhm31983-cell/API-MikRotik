<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_name',
        'ip_address',
        'device_id',
        'action',
        'module',
        'before_data',
        'after_data',
        'result',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data'  => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class);
    }

    /**
     * Helper static untuk mencatat audit log
     */
    public static function log($action, $module, $deviceId = null, $before = null, $after = null, $result = 'SUCCESS')
    {
        $user = auth()->user();
        return static::create([
            'user_id'     => $user ? $user->id : null,
            'user_name'   => $user ? $user->name : 'System',
            'ip_address'  => request()->ip(),
            'device_id'   => $deviceId,
            'action'      => $action,
            'module'      => $module,
            'before_data' => $before,
            'after_data'  => $after,
            'result'      => $result,
        ]);
    }
}
