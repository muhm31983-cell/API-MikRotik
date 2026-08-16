<?php

namespace App\Http\Controllers;

use App\Models\MikrotikDevice;
use Illuminate\Http\Request;

class TopologyController extends Controller
{
    public function index()
    {
        $devices = MikrotikDevice::with('interfaces')->get();

        $nodes = [
            [
                'id'       => 'internet',
                'label'    => 'Public Internet (ISP)',
                'type'     => 'cloud',
                'status'   => 'ONLINE',
                'icon'     => 'fa-globe',
            ],
            [
                'id'       => 'modem',
                'label'    => 'Modem / ONT WAN',
                'type'     => 'modem',
                'status'   => 'ONLINE',
                'icon'     => 'fa-network-wired',
            ]
        ];

        foreach ($devices as $dev) {
            $nodes[] = [
                'id'       => 'device_' . $dev->id,
                'label'    => $dev->name . " ({$dev->ip})",
                'type'     => 'router',
                'status'   => $dev->status,
                'icon'     => 'fa-router',
                'location' => $dev->location,
                'cpu'      => $dev->cpu_load,
            ];
        }

        return view('topology.index', compact('nodes', 'devices'));
    }
}
