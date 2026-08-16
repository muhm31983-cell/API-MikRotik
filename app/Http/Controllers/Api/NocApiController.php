<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Incident;
use App\Models\MikrotikDevice;
use App\Services\MikrotikNocService;
use Illuminate\Http\Request;

class NocApiController extends Controller
{
    protected $nocService;

    public function __construct(MikrotikNocService $nocService)
    {
        $this->nocService = $nocService;
    }

    public function getDevices()
    {
        $devices = MikrotikDevice::all();
        return response()->json(['success' => true, 'data' => $devices]);
    }

    public function getDeviceHealth($id)
    {
        $device = MikrotikDevice::findOrFail($id);
        return response()->json(['success' => true, 'device' => $device]);
    }

    public function getAlerts()
    {
        $alerts = Alert::with('device')->where('status', 'OPEN')->orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'data' => $alerts]);
    }

    public function getIncidents()
    {
        $incidents = Incident::with('device')->whereIn('status', ['OPEN', 'INVESTIGATING'])->orderBy('detected_at', 'desc')->get();
        return response()->json(['success' => true, 'data' => $incidents]);
    }

    public function pollDevice($id)
    {
        $device = MikrotikDevice::findOrFail($id);
        $res = $this->nocService->pollDeviceMetrics($device);
        return response()->json($res);
    }
}
