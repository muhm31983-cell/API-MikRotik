<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NetworkInterface extends Model
{
    use HasFactory;

    protected $table = 'interfaces';

    protected $fillable = [
        'device_id',
        'name',
        'type',
        'mac_address',
        'status',
        'rx_byte',
        'tx_byte',
        'rx_packet',
        'tx_packet',
        'rx_error',
        'tx_error',
        'speed',
        'uptime',
    ];

    public function device()
    {
        return $this->belongsTo(MikrotikDevice::class, 'device_id');
    }
}
