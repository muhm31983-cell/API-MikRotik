<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SecurityThreat extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'threat_type',
        'severity',
        'source_ip',
        'description',
        'indicators',
        'status',
        'action_taken',
    ];

    protected $casts = [
        'indicators' => 'array',
    ];

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class, 'device_id');
    }
}
