@extends('layouts.app')

@section('title', 'NOC Dashboard - MikroTik Network Monitoring')
@section('title_header', 'Network Operations Center (NOC) Dashboard')

@section('content')
<!-- Top Status Overview Cards -->
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4">
    <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-2xl shadow-xl flex flex-col justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Devices</span>
        <div class="text-2xl font-black text-white mt-1">{{ $totalDevices }}</div>
        <span class="text-[11px] text-slate-500 font-medium mt-1">Multi-Router MikroTik</span>
    </div>

    <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-2xl shadow-xl flex flex-col justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Status Device</span>
        <div class="flex items-center space-x-2 mt-1">
            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 text-xs font-bold">🟢 {{ $onlineDevices }}</span>
            <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-400 text-xs font-bold">🔴 {{ $offlineDevices }}</span>
        </div>
        <span class="text-[11px] text-slate-500 font-medium mt-1">Online / Offline</span>
    </div>

    <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-2xl shadow-xl flex flex-col justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Avg CPU Load</span>
        <div class="text-2xl font-black {{ $avgCpu > 80 ? 'text-rose-400' : ($avgCpu > 60 ? 'text-amber-400' : 'text-cyan-400') }} mt-1">{{ $avgCpu }}%</div>
        <div class="w-full bg-slate-800 h-1.5 rounded-full mt-2 overflow-hidden">
            <div class="bg-cyan-500 h-full" style="width: {{ min(100, $avgCpu) }}%"></div>
        </div>
    </div>

    <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-2xl shadow-xl flex flex-col justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Avg Memory Usage</span>
        <div class="text-2xl font-black text-purple-400 mt-1">{{ $avgMem }}%</div>
        <div class="w-full bg-slate-800 h-1.5 rounded-full mt-2 overflow-hidden">
            <div class="bg-purple-500 h-full" style="width: {{ min(100, $avgMem) }}%"></div>
        </div>
    </div>

    <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-2xl shadow-xl flex flex-col justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Internet SLA</span>
        <div class="text-2xl font-black {{ $internetStatus === 'CRITICAL' ? 'text-rose-400' : 'text-emerald-400' }} mt-1">
            {{ $avgLoss }}% Loss
        </div>
        <span class="text-[11px] text-slate-400 font-mono mt-1">Latency: {{ $avgLatency }} ms</span>
    </div>

    <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-2xl shadow-xl flex flex-col justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Open Incidents</span>
        <div class="text-2xl font-black text-rose-500 mt-1">{{ $openIncidentsCount }}</div>
        <span class="text-[11px] text-slate-500 font-medium mt-1">Active Tickets</span>
    </div>
</div>

<!-- Telemetry Chart & Incident Bar -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 p-6 rounded-2xl shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-extrabold text-white text-sm">Grafik Telemetri Resource (CPU & Memory)</h3>
                <p class="text-xs text-slate-400">Beban kerja router dalam kurun waktu terakhir</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="nocTelemetryChart"></canvas>
        </div>
    </div>

    <!-- Active Alerts & Incident Summary -->
    <div class="bg-slate-900/90 border border-slate-800 p-6 rounded-2xl shadow-xl flex flex-col justify-between space-y-4">
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-extrabold text-white text-sm">Tiket Insiden Aktif</h3>
                <a href="{{ route('incidents.index') }}" class="text-xs text-cyan-400 font-bold hover:underline">Lihat Tiket</a>
            </div>
            <div class="space-y-3 max-h-60 overflow-y-auto">
                @forelse($recentIncidents as $inc)
                    <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs flex flex-col space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-cyan-400">{{ $inc->incident_code }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $inc->severity === 'CRITICAL' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30' }}">
                                {{ $inc->severity }}
                            </span>
                        </div>
                        <p class="font-semibold text-white">{{ $inc->title }}</p>
                        <p class="text-slate-500 text-[10px]">Router: {{ $inc->device->name ?? '-' }} | {{ $inc->detected_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <div class="text-center py-10 text-xs text-slate-500">
                        <i class="fa-solid fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                        <p>Tidak ada insiden aktif saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Multi-Device Health Table -->
<div class="bg-slate-900/90 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
    <div class="p-6 border-b border-slate-800 flex items-center justify-between">
        <div>
            <h3 class="font-extrabold text-white text-sm">Ringkasan Kesehatan Perangkat MikroTik</h3>
            <p class="text-xs text-slate-400">Status real-time seluruh router jaringan</p>
        </div>
        <a href="{{ route('devices.index') }}" class="px-3 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition">
            <i class="fa-solid fa-plus mr-1"></i> Kelola Devices
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3 px-6">Nama Perangkat</th>
                    <th class="py-3 px-4">IP Address</th>
                    <th class="py-3 px-4">Status NOC</th>
                    <th class="py-3 px-4">CPU Load</th>
                    <th class="py-3 px-4">Memory</th>
                    <th class="py-3 px-4">Uptime</th>
                    <th class="py-3 px-4">Model & ROS</th>
                    <th class="py-3 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @foreach($devices as $dev)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-bold text-white">
                            {{ $dev->name }}
                            <span class="block text-[10px] text-slate-500 font-normal">{{ $dev->location ?? 'Lokasi Unspecified' }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-semibold text-cyan-400">{{ $dev->ip }}</td>
                        <td class="py-3.5 px-4">
                            @if($dev->status === 'ONLINE')
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 font-bold text-[10px]">🟢 NORMAL</span>
                            @elseif($dev->status === 'WARNING')
                                <span class="px-2.5 py-1 rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/30 font-bold text-[10px]">🟡 WARNING</span>
                            @elseif($dev->status === 'CRITICAL')
                                <span class="px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/30 font-bold text-[10px]">🔴 CRITICAL</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-slate-500/20 text-slate-400 border border-slate-500/30 font-bold text-[10px]">⚪ UNKNOWN</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono text-white font-bold">{{ $dev->cpu_load }}%</td>
                        <td class="py-3.5 px-4 font-mono text-slate-300">{{ $dev->memory_usage }}%</td>
                        <td class="py-3.5 px-4 font-mono text-slate-400">{{ $dev->uptime ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-400">
                            {{ $dev->model ?? '-' }}<br>
                            <span class="text-[10px] text-slate-500 font-mono">ROS {{ $dev->routeros_version ?? '-' }}</span>
                        </td>
                        <td class="py-3.5 px-6 text-center">
                            <a href="{{ route('devices.show', $dev->id) }}" class="px-3 py-1 bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs rounded-lg transition border border-slate-700">
                                Detail Health
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('nocTelemetryChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'CPU Load (%)',
                        data: @json($chartCpuData),
                        borderColor: '#06b6d4',
                        backgroundColor: 'rgba(6, 182, 212, 0.1)',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Memory Usage (%)',
                        data: @json($chartMemData),
                        borderColor: '#a855f7',
                        backgroundColor: 'rgba(168, 85, 247, 0.1)',
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#94a3b8' } }
                },
                scales: {
                    x: { ticks: { color: '#64748b' }, grid: { color: '#1e293b' } },
                    y: { beginAtZero: true, max: 100, ticks: { color: '#64748b' }, grid: { color: '#1e293b' } }
                }
            }
        });
    });
</script>
@endpush
