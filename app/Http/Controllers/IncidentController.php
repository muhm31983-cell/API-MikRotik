<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\MikrotikDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $query = Incident::with(['device', 'assignedToUser']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        $incidents = $query->orderBy('detected_at', 'desc')->paginate(20)->withQueryString();
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();
        $users = User::where('status', true)->get();

        return view('incidents.index', compact('incidents', 'devices', 'users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_id'   => ['required', 'exists:mikrotik_devices,id'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'severity'    => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $incCode = 'INC-' . date('Ymd') . '-' . strtoupper(Str::random(4));

        $incident = Incident::create([
            'incident_code' => $incCode,
            'device_id'     => $validated['device_id'],
            'title'         => $validated['title'],
            'description'   => $validated['description'],
            'severity'      => $validated['severity'],
            'status'        => 'OPEN',
            'assigned_to'   => $validated['assigned_to'] ?? auth()->id(),
            'detected_at'   => now(),
        ]);

        AuditLog::log('CREATE_INCIDENT', 'Incidents', $validated['device_id'], null, ['code' => $incCode]);

        return redirect()->route('incidents.index')->with('success', "Tiket insiden {$incCode} berhasil dibuat.");
    }

    public function updateStatus(Request $request, $id)
    {
        $incident = Incident::findOrFail($id);

        $validated = $request->validate([
            'status'           => ['required', 'in:OPEN,INVESTIGATING,ACKNOWLEDGED,RESOLVED,CLOSED'],
            'root_cause'       => ['nullable', 'string'],
            'resolution_notes' => ['nullable', 'string'],
        ]);

        $updateData = ['status' => $validated['status']];

        if ($validated['status'] === 'ACKNOWLEDGED' && !$incident->acknowledged_at) {
            $updateData['acknowledged_at'] = now();
        } elseif (in_array($validated['status'], ['RESOLVED', 'CLOSED']) && !$incident->resolved_at) {
            $updateData['resolved_at'] = now();
        }

        if ($request->filled('root_cause')) {
            $updateData['root_cause'] = $validated['root_cause'];
        }

        if ($request->filled('resolution_notes')) {
            $updateData['resolution_notes'] = $validated['resolution_notes'];
        }

        $incident->update($updateData);

        AuditLog::log('UPDATE_INCIDENT_STATUS', 'Incidents', $incident->device_id, null, ['code' => $incident->incident_code, 'status' => $validated['status']]);

        return redirect()->back()->with('success', "Status insiden {$incident->incident_code} diperbarui ke {$validated['status']}.");
    }
}
