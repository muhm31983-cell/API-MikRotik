<?php

namespace App\Http\Controllers;

use App\Models\MikrotikDevice;
use App\Models\NetworkInterface;
use Illuminate\Http\Request;

class InterfaceController extends Controller
{
    public function index(Request $request)
    {
        $query = NetworkInterface::with('device');

        if ($request->filled('device_id')) {
            $query->where('device_id', $request->input('device_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $interfaces = $query->orderBy('status', 'asc')->paginate(20)->withQueryString();
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();

        return view('interfaces.index', compact('interfaces', 'devices'));
    }
}
