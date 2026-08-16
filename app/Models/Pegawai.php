<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawais';

    protected $fillable = [
        'nip',
        'nama',
        'username_hotspot',
        'mac_address',
        'divisi',
        'jabatan',
        'status',
        'foto',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /**
     * Relasi ke Absensi
     */
    public function absensis()
    {
        return $this->hasMany(Absensi::class, 'pegawai_id');
    }

    /**
     * Get URL foto pegawai atau default avatar
     */
    public function getFotoUrlAttribute()
    {
        if ($this->foto && file_exists(storage_path('app/public/' . $this->foto))) {
            return asset('storage/' . $this->foto);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->nama) . '&background=4f46e5&color=fff';
    }
}
