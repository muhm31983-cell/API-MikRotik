<?php

namespace App\Http\Controllers;

use App\Models\ConfigurationChange;
use App\Models\MikrotikDevice;
use App\Services\ConfigManagerService;
use Illuminate\Http\Request;

class ConfigManagementController extends Controller
{
    protected $configService;

    public function __construct(ConfigManagerService $configService)
    {
        $this->configService = $configService;
    }

    public function index()
    {
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();
        $templates = $this->configService->getTemplates();
        $recentChanges = ConfigurationChange::with(['device', 'appliedBy'])->orderBy('created_at', 'desc')->take(10)->get();

        return view('configuration.index', compact('devices', 'templates', 'recentChanges'));
    }

    public function diff(Request $request)
    {
        $oldConfig = $request->input('old_config', "# Configuration Before\n/ip firewall filter add chain=input action=accept");
        $newConfig = $request->input('new_config', "# Configuration After\n/ip firewall filter add chain=input action=accept\n/ip firewall filter add chain=input action=drop connection-state=invalid");

        $diff = $this->configService->computeDiff($oldConfig, $newConfig);

        return view('configuration.diff', compact('diff', 'oldConfig', 'newConfig'));
    }

    public function applyTemplate(Request $request)
    {
        $validated = $request->validate([
            'device_id'       => ['required', 'exists:mikrotik_devices,id'],
            'template_key'    => ['required', 'string'],
            'custom_commands' => ['nullable', 'string'],
        ]);

        $device = MikrotikDevice::findOrFail($validated['device_id']);
        $res = $this->configService->applyTemplate($device, $validated['template_key'], $validated['custom_commands'] ?? '');

        if ($res['success']) {
            return redirect()->route('configuration.index')->with('success', $res['message']);
        } else {
            return redirect()->route('configuration.index')->with('error', $res['message']);
        }
    }
}
