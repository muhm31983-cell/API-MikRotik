<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfigurationChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'template_name',
        'config_before',
        'config_after',
        'status',
        'applied_by',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class, 'device_id');
    }

    public function appliedBy()
    {
        return $this->belongsTo(User::class, 'applied_by');
    }
}
