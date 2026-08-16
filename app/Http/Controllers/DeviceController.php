<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MikrotikDevice;
use App\Services\MikrotikNocService;
use App\Services\MikrotikRouterosApi;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    protected $nocService;

    public function __construct(MikrotikNocService $nocService)
    {
        $this->nocService = $nocService;
    }

    public function index(Request $request)
    {
        $query = MikrotikDevice::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('ip', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $devices = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();

        return view('devices.index', compact('devices'));
    }

    public function create()
    {
        return view('devices.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'ip'       => ['required', 'ip'],
            'port'     => ['required', 'numeric'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
            'api_ssl'  => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);

        $device = MikrotikDevice::create([
            'name'     => $validated['name'],
            'ip'       => $validated['ip'],
            'port'     => $validated['port'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'api_ssl'  => $request->boolean('api_ssl'),
            'location' => $validated['location'],
            'status'   => 'UNKNOWN',
        ]);

        AuditLog::log('CREATE_DEVICE', 'Devices', $device->id, null, ['name' => $device->name, 'ip' => $device->ip]);

        // Attempt initial polling
        $this->nocService->pollDeviceMetrics($device);

        return redirect()->route('devices.index')->with('success', "Perangkat MikroTik '{$device->name}' berhasil ditambahkan.");
    }

    public function show($id)
    {
        $device = MikrotikDevice::with(['interfaces', 'incidents' => function($q) {
            $q->orderBy('detected_at', 'desc')->take(10);
        }, 'alerts' => function($q) {
            $q->orderBy('created_at', 'desc')->take(10);
        }])->findOrFail($id);

        $clients = $this->nocService->getActiveClients($device);

        return view('devices.show', compact('device', 'clients'));
    }

    public function edit($id)
    {
        $device = MikrotikDevice::findOrFail($id);
        return view('devices.edit', compact('device'));
    }

    public function update(Request $request, $id)
    {
        $device = MikrotikDevice::findOrFail($id);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'ip'       => ['required', 'ip'],
            'port'     => ['required', 'numeric'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['nullable', 'string'],
            'api_ssl'  => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);

        $before = $device->toArray();

        $device->name = $validated['name'];
        $device->ip = $validated['ip'];
        $device->port = $validated['port'];
        $device->username = $validated['username'];
        if (!empty($validated['password'])) {
            $device->password = $validated['password'];
        }
        $device->api_ssl = $request->boolean('api_ssl');
        $device->location = $validated['location'];
        $device->save();

        AuditLog::log('UPDATE_DEVICE', 'Devices', $device->id, $before, $device->toArray());

        return redirect()->route('devices.index')->with('success', "Perangkat MikroTik '{$device->name}' berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $device = MikrotikDevice::findOrFail($id);
        $name = $device->name;
        $device->delete();

        AuditLog::log('DELETE_DEVICE', 'Devices', null, ['name' => $name]);

        return redirect()->route('devices.index')->with('success', "Perangkat '{$name}' telah dihapus.");
    }

    public function testConnection($id)
    {
        $device = MikrotikDevice::findOrFail($id);
        $res = $this->nocService->pollDeviceMetrics($device);

        return response()->json($res);
    }
}
