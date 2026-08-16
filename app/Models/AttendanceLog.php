<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    use HasFactory;

    protected $table = 'attendance_logs';

    protected $fillable = [
        'status',
        'type',
        'message',
        'details',
        'synced_at',
    ];

    protected $casts = [
        'details' => 'array',
        'synced_at' => 'datetime',
    ];
}
