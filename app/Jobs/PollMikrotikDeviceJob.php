<?php

namespace App\Jobs;

use App\Models\MikrotikDevice;
use App\Services\AlertEngineService;
use App\Services\InternetSlaService;
use App\Services\MikrotikNocService;
use App\Services\SecurityDetectionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PollMikrotikDeviceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $device;

    public function __construct(MikrotikDevice $device)
    {
        $this->device = $device;
    }

    public function handle(
        MikrotikNocService $nocService,
        InternetSlaService $slaService,
        AlertEngineService $alertEngine,
        SecurityDetectionService $securityService
    ): void {
        // 1. Poll Device & Interfaces Metrics
        $nocService->pollDeviceMetrics($this->device);

        // 2. Poll Internet SLA Ping
        $slaService->monitorInternet($this->device);

        // 3. Evaluate Alert Rules
        $alertEngine->evaluateRules($this->device);

        // 4. Scan Threat Anomalies
        $securityService->scanThreats($this->device);
    }
}
