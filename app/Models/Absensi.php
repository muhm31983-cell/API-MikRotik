<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $table = 'absensis';

    protected $fillable = [
        'pegawai_id',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'status',
        'durasi_menit',
        'ip_address',
        'mac_address',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'durasi_menit' => 'integer',
    ];

    /**
     * Relasi ke Pegawai
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Format durasi kerja (Jam & Menit)
     */
    public function getFormattedDurasiAttribute()
    {
        if (!$this->durasi_menit || $this->durasi_menit <= 0) {
            return '-';
        }
        $jam = floor($this->durasi_menit / 60);
        $menit = $this->durasi_menit % 60;

        if ($jam > 0) {
            return "{$jam} jam {$menit} m";
        }
        return "{$menit} m";
    }
}
