<?php

namespace App\Console\Commands;

use App\Jobs\PollMikrotikDeviceJob;
use App\Models\MikrotikDevice;
use Illuminate\Console\Command;

class NocMonitorCommand extends Command
{
    protected $signature = 'noc:monitor';

    protected $description = 'Jalankan monitoring berkala untuk seluruh perangkat MikroTik NOC';

    public function handle()
    {
        $devices = MikrotikDevice::all();
        $this->info("Memulai monitoring untuk {$devices->count()} perangkat MikroTik...");

        foreach ($devices as $device) {
            PollMikrotikDeviceJob::dispatch($device);
            $this->info("✓ Dispatched poll job for router: {$device->name} ({$device->ip})");
        }

        return Command::SUCCESS;
    }
}
