<?php

namespace App\Console\Commands;

use App\Services\MikrotikService;
use Illuminate\Console\Command;

class SyncAttendanceCommand extends Command
{
    /**
     * Nama dan signature command.
     */
    protected $signature = 'sync:attendance';

    /**
     * Deskripsi command.
     */
    protected $description = 'Sinkronisasi data absensi dari user aktif MikroTik Hotspot';

    /**
     * Eksekusi command.
     */
    public function handle(MikrotikService $mikrotikService)
    {
        $this->info('Memulai sinkronisasi absensi MikroTik...');

        $result = $mikrotikService->syncAttendance();

        if ($result['success']) {
            $this->info("✓ " . $result['message']);
            return Command::SUCCESS;
        } else {
            $this->error("✗ Gagal sinkronisasi: " . $result['message']);
            return Command::FAILURE;
        }
    }
}
