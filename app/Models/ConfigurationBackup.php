<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfigurationBackup extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'filename',
        'backup_type',
        'file_path',
        'file_size',
        'created_by',
    ];

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class, 'device_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
