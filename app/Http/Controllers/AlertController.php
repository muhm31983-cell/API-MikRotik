<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\AuditLog;
use App\Models\MikrotikDevice;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $query = Alert::with(['device', 'rule', 'acknowledgedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        if ($request->filled('device_id')) {
            $query->where('device_id', $request->input('device_id'));
        }

        $alerts = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();

        return view('alerts.index', compact('alerts', 'devices'));
    }

    public function rulesIndex()
    {
        $rules = AlertRule::orderBy('id', 'asc')->get();
        return view('alerts.rules', compact('rules'));
    }

    public function rulesStore(Request $request)
    {
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:150'],
            'metric_type'     => ['required', 'string'],
            'operator'        => ['required', 'string'],
            'threshold_value' => ['required', 'numeric'],
            'severity'        => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
        ]);

        AlertRule::create($validated);
        AuditLog::log('CREATE_ALERT_RULE', 'Alerts', null, null, $validated);

        return redirect()->route('alert-rules.index')->with('success', 'Aturan Alert Rule berhasil ditambahkan.');
    }

    public function acknowledge($id)
    {
        $alert = Alert::findOrFail($id);
        $alert->update([
            'status'          => 'ACKNOWLEDGED',
            'acknowledged_at' => now(),
            'acknowledged_by' => auth()->id(),
        ]);

        AuditLog::log('ACKNOWLEDGE_ALERT', 'Alerts', $alert->device_id, null, ['alert_id' => $alert->id]);

        return redirect()->back()->with('success', 'Alert berhasil di-acknowledge.');
    }

    public function resolve($id)
    {
        $alert = Alert::findOrFail($id);
        $alert->update([
            'status'      => 'RESOLVED',
            'resolved_at' => now(),
        ]);

        AuditLog::log('RESOLVE_ALERT', 'Alerts', $alert->device_id, null, ['alert_id' => $alert->id]);

        return redirect()->back()->with('success', 'Alert ditandai selesai (RESOLVED).');
    }
}
