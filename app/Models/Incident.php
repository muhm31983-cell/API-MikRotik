<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_code',
        'device_id',
        'title',
        'description',
        'severity',
        'status',
        'assigned_to',
        'detected_at',
        'acknowledged_at',
        'resolved_at',
        'root_cause',
        'resolution_notes',
    ];

    protected $casts = [
        'detected_at'     => 'datetime',
        'acknowledged_at' => 'datetime',
        'resolved_at'     => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class, 'device_id');
    }

    public function assignedToUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
