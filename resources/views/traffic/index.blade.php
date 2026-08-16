@extends('layouts.app')

@section('title', 'Monitoring Traffic - NOC System')
@section('title_header', 'Monitoring Traffic & Bandwidth Real-Time')

@section('content')
<div class="space-y-6">
    <!-- Selector Bar -->
    <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
        <form action="{{ route('traffic.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1">Pilih Perangkat Router</label>
                <select name="device_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500">
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}" {{ $selectedDeviceId == $dev->id ? 'selected' : '' }}>{{ $dev->name }} ({{ $dev->ip }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase mb-1">Pilih Antarmuka (Interface)</label>
                <select name="interface" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
                    @foreach($interfaces as $if)
                        <option value="{{ $if->name }}" {{ $selectedIface == $if->name ? 'selected' : '' }}>{{ $if->name }} [{{ $if->status }}]</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                    <i class="fa-solid fa-rotate mr-1"></i> Refresh Traffic Data
                </button>
            </div>
        </form>
    </div>

    <!-- Traffic Chart Card -->
    <div class="bg-slate-900/90 border border-slate-800 p-6 rounded-2xl shadow-xl space-y-4">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between border-b border-slate-800 pb-4">
            <div>
                <h3 class="font-extrabold text-white text-base">Grafik Bandwidth (RX vs TX Rate)</h3>
                <p class="text-xs text-slate-400">Router: <strong class="text-white">{{ $selectedDevice->name ?? '-' }}</strong> | Interface: <strong class="text-cyan-400 font-mono">{{ $selectedIface }}</strong></p>
            </div>
            <div class="flex items-center space-x-3 text-xs font-mono">
                <span class="text-emerald-400 font-bold">🟢 Download (RX)</span>
                <span class="text-indigo-400 font-bold">🔵 Upload (TX)</span>
            </div>
        </div>

        <div class="h-80">
            <canvas id="realtimeTrafficChart"></canvas>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('realtimeTrafficChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Download (RX Mbps)',
                        data: @json($chartRxData),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Upload (TX Mbps)',
                        data: @json($chartTxData),
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        fill: true,
                        tension: 0.3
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
                    y: { beginAtZero: true, ticks: { color: '#64748b' }, grid: { color: '#1e293b' } }
                }
            }
        });
    });
</script>
@endpush
