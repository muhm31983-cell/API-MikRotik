<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'metric_type',
        'operator',
        'threshold_value',
        'severity',
        'is_active',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'threshold_value' => 'float',
    ];
}
