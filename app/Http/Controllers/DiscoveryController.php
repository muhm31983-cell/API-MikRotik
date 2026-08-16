<?php

namespace App\Http\Controllers;

use App\Models\AutoDiscovery;
use App\Models\MikrotikDevice;
use App\Services\AutoDiscoveryService;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    protected $discoveryService;

    public function __construct(AutoDiscoveryService $discoveryService)
    {
        $this->discoveryService = $discoveryService;
    }

    public function index()
    {
        $discoveries = AutoDiscovery::with('runner')->orderBy('created_at', 'desc')->paginate(10);
        $devices = MikrotikDevice::all();
        return view('discovery.index', compact('discoveries', 'devices'));
    }

    public function scan(Request $request)
    {
        $validated = $request->validate([
            'ip_range' => ['required', 'string'],
        ]);

        $res = $this->discoveryService->discoverIpRange($validated['ip_range']);

        return redirect()->route('discovery.index')->with('success', "Scanning selesai. Ditemukan {$res['discovered_count']} perangkat MikroTik.");
    }

    public function scanNeighbors(Request $request)
    {
        $validated = $request->validate([
            'device_id' => ['required', 'exists:mikrotik_devices,id'],
        ]);

        $device = MikrotikDevice::findOrFail($validated['device_id']);
        $nocService = app(\App\Services\MikrotikNocService::class);
        $res = $nocService->getNeighbors($device);

        if (!$res['success']) {
            return redirect()->route('discovery.index')->with('error', "Gagal mendeteksi tetangga: " . $res['message']);
        }

        $neighbors = $res['data'];
        $selectedDevice = $device;
        $discoveries = AutoDiscovery::with('runner')->orderBy('created_at', 'desc')->paginate(10);
        $devices = MikrotikDevice::all();

        return view('discovery.index', compact('discoveries', 'devices', 'neighbors', 'selectedDevice'));
    }

    public function importNeighbor(Request $request)
    {
        $validated = $request->validate([
            'parent_device_id' => ['required', 'exists:mikrotik_devices,id'],
            'ip'               => ['required', 'ip'],
            'name'             => ['required', 'string', 'max:150'],
            'port'             => ['required', 'numeric'],
            'location'         => ['nullable', 'string', 'max:150'],
        ]);

        $parent = MikrotikDevice::findOrFail($validated['parent_device_id']);

        // Check if already registered
        $exists = MikrotikDevice::where('ip', $validated['ip'])->exists();
        if ($exists) {
            return redirect()->route('devices.index')->with('error', "Perangkat dengan IP {$validated['ip']} sudah terdaftar.");
        }

        // Create new device and copy credentials from parent
        $device = MikrotikDevice::create([
            'name'     => $validated['name'],
            'ip'       => $validated['ip'],
            'port'     => $validated['port'],
            'username' => $parent->username,
            'password' => $parent->password, // will be decrypted from parent and re-encrypted on write due to model attributes
            'location' => $validated['location'] ?? "MNDP Discovered via {$parent->name}",
            'status'   => 'UNKNOWN',
        ]);

        // Attempt immediate connection & polling
        $nocService = app(\App\Services\MikrotikNocService::class);
        $pollRes = $nocService->pollDeviceMetrics($device);

        if ($pollRes['success']) {
            return redirect()->route('devices.index')->with('success', "Perangkat '{$device->name}' berhasil diimport dan terhubung.");
        } else {
            return redirect()->route('devices.index')->with('warning', "Perangkat '{$device->name}' berhasil dibuat, tetapi gagal terhubung dengan kredensial default: " . ($pollRes['message'] ?? ''));
        }
    }
}

