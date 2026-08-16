<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use Illuminate\Database\Seeder;

class PegawaiSeeder extends Seeder
{
    public function run(): void
    {
        $pegawais = [
            [
                'nip'              => 'PEG-1001',
                'nama'             => 'Ahmad Sanjaya',
                'username_hotspot' => 'ahmad.sanjaya',
                'mac_address'      => 'A4:C3:F0:11:22:33',
                'divisi'           => 'IT & Software',
                'jabatan'          => 'Senior Developer',
                'status'           => true,
            ],
            [
                'nip'              => 'PEG-1002',
                'nama'             => 'Budi Pratama',
                'username_hotspot' => 'budi.pratama',
                'mac_address'      => 'B8:27:EB:44:55:66',
                'divisi'           => 'IT & Software',
                'jabatan'          => 'Network Engineer',
                'status'           => true,
            ],
            [
                'nip'              => 'PEG-1003',
                'nama'             => 'Citra Dewi',
                'username_hotspot' => 'citra.dewi',
                'mac_address'      => 'CC:D2:9F:77:88:99',
                'divisi'           => 'Finance & HR',
                'jabatan'          => 'HR Manager',
                'status'           => true,
            ],
            [
                'nip'              => 'PEG-1004',
                'nama'             => 'Dian Sastro',
                'username_hotspot' => 'dian.sastro',
                'mac_address'      => 'DD:AA:88:11:00:22',
                'divisi'           => 'Marketing',
                'jabatan'          => 'Content Creator',
                'status'           => true,
            ],
            [
                'nip'              => 'PEG-1005',
                'nama'             => 'Eko Wijaya',
                'username_hotspot' => 'eko.wijaya',
                'mac_address'      => 'EE:FF:11:22:33:44',
                'divisi'           => 'Operational',
                'jabatan'          => 'Supervisor',
                'status'           => true,
            ],
        ];

        foreach ($pegawais as $peg) {
            Pegawai::updateOrCreate(
                ['username_hotspot' => $peg['username_hotspot']],
                $peg
            );
        }
    }
}
