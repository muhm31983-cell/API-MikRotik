<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\Setting;
use App\Services\MikrotikService;
use Illuminate\Http\Request;

class MikrotikController extends Controller
{
    protected $mikrotikService;

    public function __construct(MikrotikService $mikrotikService)
    {
        $this->mikrotikService = $mikrotikService;
    }

    public function index()
    {
        $credentials = $this->mikrotikService->getCredentials();
        $status = $this->mikrotikService->testConnection();
        $logs = AttendanceLog::orderBy('created_at', 'desc')->take(20)->get();

        return view('mikrotik.index', compact('credentials', 'status', 'logs'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'mikrotik_ip'       => ['required', 'string'],
            'mikrotik_port'     => ['required', 'numeric'],
            'mikrotik_user'     => ['required', 'string'],
            'mikrotik_password' => ['nullable', 'string'],
            'mikrotik_ssl'      => ['nullable', 'boolean'],
        ]);

        Setting::set('mikrotik_ip', $validated['mikrotik_ip']);
        Setting::set('mikrotik_port', $validated['mikrotik_port']);
        Setting::set('mikrotik_user', $validated['mikrotik_user']);
        
        if (!empty($validated['mikrotik_password'])) {
            Setting::set('mikrotik_password', $validated['mikrotik_password']);
        }
        
        Setting::set('mikrotik_ssl', $request->has('mikrotik_ssl') ? '1' : '0');

        return redirect()->route('mikrotik.index')->with('success', 'Konfigurasi MikroTik berhasil diperbarui.');
    }

    public function testConnection(Request $request)
    {
        $customConfig = [
            'ip'       => $request->input('ip', Setting::get('mikrotik_ip')),
            'port'     => $request->input('port', Setting::get('mikrotik_port', 8728)),
            'username' => $request->input('username', Setting::get('mikrotik_user')),
            'password' => $request->input('password') ?: Setting::get('mikrotik_password'),
            'ssl'      => $request->boolean('ssl'),
        ];

        $result = $this->mikrotikService->testConnection($customConfig);

        return response()->json($result);
    }
}
