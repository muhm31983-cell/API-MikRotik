@extends('layouts.app')

@section('title', 'NOC Dashboard - CyberITNet v7')
@section('title_header', 'Network Operations Center (NOC) Dashboard')

@push('styles')
<style>
    .glass-card-v7 {
        background: linear-gradient(145deg, rgba(15,23,42,0.6), rgba(15,23,42,0.4));
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255,255,255,0.08);
        box-shadow: 0 10px 30px -10px rgba(0,0,0,0.5), inset 0 1px 0 rgba(255,255,255,0.05);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    .glass-card-v7::before {
        content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
        background: linear-gradient(90deg, transparent, var(--card-accent, rgba(6,182,212,0.5)), transparent);
        opacity: 0; transition: opacity 0.3s;
    }
    .glass-card-v7:hover {
        border-color: rgba(255,255,255,0.15);
        transform: translateY(-2px);
        box-shadow: 0 20px 40px -10px rgba(0,0,0,0.6), inset 0 1px 0 rgba(255,255,255,0.1);
    }
    .glass-card-v7:hover::before { opacity: 1; }

    .btn-action-v7 {
        background: linear-gradient(135deg, rgba(255,255,255,0.05), rgba(255,255,255,0.01));
        border: 1px solid rgba(255,255,255,0.1);
        backdrop-filter: blur(4px);
        transition: all 0.2s;
    }
    .btn-action-v7:hover {
        background: rgba(6,182,212,0.15);
        border-color: rgba(34,211,238,0.4);
        color: #22d3ee;
        box-shadow: 0 0 15px rgba(6,182,212,0.2);
    }
    .table-row-v7 { transition: all 0.2s; border-bottom: 1px solid rgba(255,255,255,0.03); }
    .table-row-v7:hover { background: rgba(255,255,255,0.03); }
</style>
@endpush

@section('content')
<!-- Top Status Overview Cards -->
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-5">
    <div class="glass-card-v7 p-5 rounded-2xl flex flex-col justify-between" style="--card-accent: #38bdf8;">
        <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">Total Devices</span>
        <div class="text-3xl font-tech font-black text-transparent bg-clip-text bg-gradient-to-r from-sky-400 to-cyan-300 mt-2 filter drop-shadow-[0_0_8px_rgba(56,189,248,0.5)]">{{ $totalDevices }}</div>
        <span class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-2 border-t border-white/5 pt-2">Multi-Router Setup</span>
    </div>

    <div class="glass-card-v7 p-5 rounded-2xl flex flex-col justify-between" style="--card-accent: #10b981;">
        <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">Node Status</span>
        <div class="flex flex-col space-y-1.5 mt-2">
            <div class="flex items-center space-x-2">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_#10b981]"></span>
                <span class="text-emerald-400 text-xs font-bold font-tech">{{ $onlineDevices }} Online</span>
            </div>
            <div class="flex items-center space-x-2">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-400 shadow-[0_0_8px_#f43f5e]"></span>
                <span class="text-rose-400 text-xs font-bold font-tech">{{ $offlineDevices }} Offline</span>
            </div>
        </div>
        <span class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-2 border-t border-white/5 pt-2">Live Status</span>
    </div>

    <div class="glass-card-v7 p-5 rounded-2xl flex flex-col justify-between" style="--card-accent: {{ $avgCpu > 80 ? '#f43f5e' : '#a855f7' }};">
        <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">Core Load</span>
        <div class="text-3xl font-tech font-black {{ $avgCpu > 80 ? 'text-rose-400 drop-shadow-[0_0_8px_rgba(244,63,94,0.5)]' : 'text-purple-400 drop-shadow-[0_0_8px_rgba(168,85,247,0.5)]' }} mt-2">
            {{ $avgCpu }}<span class="text-sm">%</span>
        </div>
        <div class="w-full bg-slate-800/50 h-1.5 rounded-full mt-3 overflow-hidden border border-white/5">
            <div class="{{ $avgCpu > 80 ? 'bg-gradient-to-r from-rose-600 to-rose-400 shadow-[0_0_10px_#f43f5e]' : 'bg-gradient-to-r from-purple-600 to-purple-400 shadow-[0_0_10px_#a855f7]' }} h-full" style="width: {{ min(100, $avgCpu) }}%"></div>
        </div>
    </div>

    <div class="glass-card-v7 p-5 rounded-2xl flex flex-col justify-between" style="--card-accent: #22d3ee;">
        <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">RAM Usage</span>
        <div class="text-3xl font-tech font-black text-cyan-400 drop-shadow-[0_0_8px_rgba(34,211,238,0.5)] mt-2">
            {{ $avgMem }}<span class="text-sm">%</span>
        </div>
        <div class="w-full bg-slate-800/50 h-1.5 rounded-full mt-3 overflow-hidden border border-white/5">
            <div class="bg-gradient-to-r from-cyan-600 to-cyan-300 shadow-[0_0_10px_#22d3ee] h-full" style="width: {{ min(100, $avgMem) }}%"></div>
        </div>
    </div>

    <div class="glass-card-v7 p-5 rounded-2xl flex flex-col justify-between" style="--card-accent: {{ $internetStatus === 'CRITICAL' ? '#f43f5e' : '#10b981' }};">
        <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">Uplink SLA</span>
        <div class="text-2xl font-tech font-black {{ $internetStatus === 'CRITICAL' ? 'text-rose-400 drop-shadow-[0_0_8px_rgba(244,63,94,0.5)]' : 'text-emerald-400 drop-shadow-[0_0_8px_rgba(16,185,129,0.5)]' }} mt-2">
            {{ $avgLoss }}% <span class="text-xs uppercase tracking-widest">Loss</span>
        </div>
        <span class="text-[10px] text-slate-400 font-tech mt-2 border-t border-white/5 pt-2">LATENCY: {{ $avgLatency }} ms</span>
    </div>

    <div class="glass-card-v7 p-5 rounded-2xl flex flex-col justify-between" style="--card-accent: #fbbf24;">
        <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">Incidents</span>
        <div class="text-3xl font-tech font-black text-amber-400 drop-shadow-[0_0_8px_rgba(251,191,36,0.5)] mt-2">{{ $openIncidentsCount }}</div>
        <span class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-2 border-t border-white/5 pt-2">Active Tickets</span>
    </div>
</div>

<!-- Telemetry Chart & Incident Bar -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 glass-card-v7 p-6 rounded-3xl" style="--card-accent: #8b5cf6;">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="font-black text-white text-sm uppercase tracking-widest bg-gradient-to-r from-white to-purple-300 bg-clip-text text-transparent">Telemetry Graph</h3>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">Aggregated Core & Memory Load</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-purple-500 animate-pulse"></span>
                <span class="text-[9px] font-tech text-purple-400">LIVE FEED</span>
            </div>
        </div>
        <div class="h-[280px]">
            <canvas id="nocTelemetryChart"></canvas>
        </div>
    </div>

    <!-- Active Alerts & Incident Summary -->
    <div class="glass-card-v7 p-6 rounded-3xl flex flex-col justify-between" style="--card-accent: #f43f5e;">
        <div class="flex-1 flex flex-col">
            <div class="flex items-center justify-between mb-6 border-b border-white/5 pb-4">
                <h3 class="font-black text-white text-sm uppercase tracking-widest bg-gradient-to-r from-white to-rose-300 bg-clip-text text-transparent">Active Alerts</h3>
                <a href="{{ route('incidents.index') }}" class="text-[10px] text-cyan-400 font-black uppercase hover:text-cyan-300 transition tracking-widest">View All <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
            <div class="space-y-3 max-h-[250px] overflow-y-auto pr-2 custom-scrollbar">
                @forelse($recentIncidents as $inc)
                    <div class="p-3 rounded-xl bg-white/[0.03] hover:bg-white/[0.06] border border-white/5 transition-all group flex flex-col space-y-2 relative overflow-hidden">
                        <div class="absolute left-0 top-0 bottom-0 w-1 {{ $inc->severity === 'CRITICAL' ? 'bg-rose-500 shadow-[0_0_10px_#f43f5e]' : 'bg-amber-500 shadow-[0_0_10px_#fbbf24]' }}"></div>
                        
                        <div class="flex items-center justify-between pl-2">
                            <span class="font-tech font-bold text-[10px] text-cyan-400 tracking-widest">{{ $inc->incident_code }}</span>
                            <span class="px-2 py-0.5 rounded text-[8px] font-black tracking-widest uppercase {{ $inc->severity === 'CRITICAL' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30' }}">
                                {{ $inc->severity }}
                            </span>
                        </div>
                        <p class="font-bold text-white text-xs pl-2 group-hover:text-cyan-200 transition">{{ $inc->title }}</p>
                        <div class="flex items-center justify-between text-[9px] font-bold text-slate-500 uppercase tracking-widest pl-2">
                            <span><i class="fa-solid fa-server mr-1"></i> {{ $inc->device->name ?? '-' }}</span>
                            <span>{{ $inc->detected_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 text-xs text-slate-500 flex flex-col items-center justify-center h-full border border-dashed border-white/10 rounded-xl">
                        <div class="w-12 h-12 rounded-full bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-3 shadow-[0_0_15px_rgba(16,185,129,0.2)]">
                            <i class="fa-solid fa-shield-check text-xl"></i>
                        </div>
                        <p class="font-bold uppercase tracking-widest text-[10px]">All Systems Clear</p>
                        <p class="text-[9px] mt-1 text-slate-600">No active incidents detected.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Multi-Device Health Table -->
<div class="glass-card-v7 rounded-3xl mt-6">
    <div class="p-6 border-b border-white/5 flex items-center justify-between bg-white/[0.01]">
        <div>
            <h3 class="font-black text-white text-sm uppercase tracking-widest bg-gradient-to-r from-white to-cyan-300 bg-clip-text text-transparent">Infrastructure Health</h3>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">Real-time status of managed nodes</p>
        </div>
        <a href="{{ route('devices.index') }}" class="px-4 py-2 bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-black text-[10px] uppercase tracking-widest rounded-xl shadow-[0_5px_15px_-3px_rgba(6,182,212,0.4)] border border-cyan-400/30 transition-all transform active:scale-95 flex items-center">
            <i class="fa-solid fa-microchip mr-2"></i> Manage Nodes
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-white/[0.03] text-slate-400 uppercase tracking-[0.2em] font-black text-[9px]">
                    <th class="py-4 px-6 border-b border-white/5">Device Identity</th>
                    <th class="py-4 px-4 border-b border-white/5">IPv4 Address</th>
                    <th class="py-4 px-4 border-b border-white/5">NOC Status</th>
                    <th class="py-4 px-4 border-b border-white/5">CPU</th>
                    <th class="py-4 px-4 border-b border-white/5">Memory</th>
                    <th class="py-4 px-4 border-b border-white/5">Uptime</th>
                    <th class="py-4 px-4 border-b border-white/5">Platform</th>
                    <th class="py-4 px-6 text-center border-b border-white/5">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($devices as $dev)
                    <tr class="table-row-v7 group">
                        <td class="py-4 px-6">
                            <div class="font-bold text-white group-hover:text-cyan-300 transition">{{ $dev->name }}</div>
                            <div class="text-[9px] text-slate-500 font-bold uppercase tracking-widest mt-1">{{ $dev->location ?? 'LOC: UNSPECIFIED' }}</div>
                        </td>
                        <td class="py-4 px-4 font-tech font-bold text-cyan-400 text-[11px]">{{ $dev->ip }}</td>
                        <td class="py-4 px-4">
                            @if($dev->status === 'ONLINE')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-black text-[9px] tracking-widest shadow-[0_0_10px_rgba(16,185,129,0.1)]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span> NORMAL
                                </span>
                            @elseif($dev->status === 'WARNING')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-amber-500/10 text-amber-400 border border-amber-500/20 font-black text-[9px] tracking-widest shadow-[0_0_10px_rgba(251,191,36,0.1)]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span> WARN
                                </span>
                            @elseif($dev->status === 'CRITICAL')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-rose-500/10 text-rose-400 border border-rose-500/20 font-black text-[9px] tracking-widest shadow-[0_0_10px_rgba(244,63,94,0.1)]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5 animate-pulse"></span> CRIT
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-500/10 text-slate-400 border border-slate-500/20 font-black text-[9px] tracking-widest">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5"></span> UNKN
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-4 font-tech font-bold text-white text-[11px] {{ $dev->cpu_load > 80 ? 'text-rose-400' : '' }}">{{ $dev->cpu_load }}<span class="text-slate-500">%</span></td>
                        <td class="py-4 px-4 font-tech font-bold text-white text-[11px] {{ $dev->memory_usage > 85 ? 'text-rose-400' : '' }}">{{ $dev->memory_usage }}<span class="text-slate-500">%</span></td>
                        <td class="py-4 px-4 font-tech font-bold text-slate-400 text-[10px]">{{ $dev->uptime ?? '-' }}</td>
                        <td class="py-4 px-4">
                            <div class="text-slate-300 font-bold text-[10px] uppercase tracking-wider">{{ $dev->model ?? '-' }}</div>
                            <div class="text-[9px] text-purple-400 font-tech mt-0.5">ROS {{ $dev->routeros_version ?? '-' }}</div>
                        </td>
                        <td class="py-4 px-6 text-center">
                            <a href="{{ route('devices.show', $dev->id) }}" class="btn-action-v7 px-3 py-1.5 text-white font-bold text-[9px] uppercase tracking-widest rounded-lg inline-flex items-center">
                                <i class="fa-solid fa-chart-pie mr-1.5"></i> Inspect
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
<style>
    /* Custom scrollbar for incident list */
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(34,211,238,0.5); }
</style>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('nocTelemetryChart').getContext('2d');
        
        // Luxury gradients for chart
        const cpuGradient = ctx.createLinearGradient(0, 0, 0, 300);
        cpuGradient.addColorStop(0, 'rgba(168, 85, 247, 0.4)');
        cpuGradient.addColorStop(1, 'rgba(168, 85, 247, 0.01)');
        
        const memGradient = ctx.createLinearGradient(0, 0, 0, 300);
        memGradient.addColorStop(0, 'rgba(6, 182, 212, 0.4)');
        memGradient.addColorStop(1, 'rgba(6, 182, 212, 0.01)');

        // Futuristic Chart styling
        Chart.defaults.font.family = 'Inter';
        Chart.defaults.color = '#64748b';

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'CPU Core Load (%)',
                        data: @json($chartCpuData),
                        borderColor: '#a855f7',
                        borderWidth: 2,
                        backgroundColor: cpuGradient,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#050b14',
                        pointBorderColor: '#a855f7',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#a855f7'
                    },
                    {
                        label: 'Memory Allocation (%)',
                        data: @json($chartMemData),
                        borderColor: '#06b6d4',
                        borderWidth: 2,
                        backgroundColor: memGradient,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#050b14',
                        pointBorderColor: '#06b6d4',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#06b6d4'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: { 
                        labels: { 
                            color: '#cbd5e1',
                            font: { family: 'Inter', size: 10, weight: 'bold' },
                            usePointStyle: true,
                            boxWidth: 8
                        } 
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15,23,42,0.9)',
                        titleColor: '#fff',
                        bodyColor: '#cbd5e1',
                        titleFont: { family: 'Orbitron', size: 11 },
                        bodyFont: { family: 'Inter', size: 11, weight: 'bold' },
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: true
                    }
                },
                scales: {
                    x: { 
                        ticks: { color: '#64748b', font: { size: 9, weight: 'bold' } }, 
                        grid: { color: 'rgba(255,255,255,0.03)', drawBorder: false } 
                    },
                    y: { 
                        beginAtZero: true, 
                        max: 100, 
                        ticks: { color: '#64748b', font: { family: 'Orbitron', size: 10 }, stepSize: 25 }, 
                        grid: { color: 'rgba(255,255,255,0.03)', drawBorder: false } 
                    }
                }
            }
        });
    });
</script>
@endpush
