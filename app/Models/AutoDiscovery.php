<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AutoDiscovery extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_range',
        'status',
        'results_json',
        'discovered_count',
        'run_by',
    ];

    protected $casts = [
        'results_json' => 'array',
    ];

    public function runner()
    {
        return $this->belongsTo(User::class, 'run_by');
    }
}
