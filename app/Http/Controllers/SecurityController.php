<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MikrotikDevice;
use App\Models\SecurityThreat;
use App\Services\SecurityDetectionService;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    protected $securityService;

    public function __construct(SecurityDetectionService $securityService)
    {
        $this->securityService = $securityService;
    }

    public function index(Request $request)
    {
        $query = SecurityThreat::with('device');

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $threats = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();

        return view('security.index', compact('threats', 'devices'));
    }

    public function scanNow($deviceId)
    {
        $device = MikrotikDevice::findOrFail($deviceId);
        $res = $this->securityService->scanThreats($device);

        return response()->json($res);
    }

    public function updateThreatStatus(Request $request, $id)
    {
        $threat = SecurityThreat::findOrFail($id);

        $validated = $request->validate([
            'status'       => ['required', 'in:UNREVIEWED,CONFIRMED,MITIGATED,FALSE_POSITIVE'],
            'action_taken' => ['nullable', 'string'],
        ]);

        $threat->update($validated);

        AuditLog::log('REVIEW_SECURITY_THREAT', 'Security', $threat->device_id, null, ['threat_id' => $threat->id, 'status' => $validated['status']]);

        return redirect()->back()->with('success', 'Status potensi ancaman berhasil diperbarui.');
    }
}
