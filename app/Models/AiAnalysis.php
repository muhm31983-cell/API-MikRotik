<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiAnalysis extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'user_id',
        'user_query',
        'telemetry_snapshot',
        'gemini_response',
        'status',
        'severity',
        'problem',
        'evidence',
        'baseline_comparison',
        'root_cause_hypothesis',
        'confidence',
        'risk',
        'recommended_actions',
        'verification_steps',
        'requires_human_approval',
        'approval_status',
        'approved_by',
        'approved_at',
        'executed_commands',
        'execution_results',
        'execution_status',
        'before_state',
        'after_state',
        'verification_result',
        'gemini_error',
    ];

    protected $casts = [
        'telemetry_snapshot'     => 'array',
        'gemini_response'        => 'array',
        'evidence'               => 'array',
        'baseline_comparison'    => 'array',
        'root_cause_hypothesis'  => 'array',
        'recommended_actions'    => 'array',
        'verification_steps'     => 'array',
        'executed_commands'      => 'array',
        'execution_results'      => 'array',
        'before_state'           => 'array',
        'after_state'            => 'array',
        'requires_human_approval' => 'boolean',
        'confidence'             => 'float',
        'approved_at'            => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class, 'device_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
