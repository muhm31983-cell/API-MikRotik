@extends('layouts.app')

@section('title', 'Internet SLA Monitoring - NOC System')
@section('title_header', 'Monitoring Internet SLA & Quality of Service')

@section('content')
<!-- SLA Header Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-slate-900/90 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <span class="text-xs text-slate-400 font-bold block uppercase">Status SLA Global</span>
        <div class="text-2xl font-black mt-1 {{ $statusGlobal === 'CRITICAL' ? 'text-rose-400' : 'text-emerald-400' }}">
            {{ $statusGlobal === 'CRITICAL' ? '🔴 CRITICAL' : '🟢 ONLINE' }}
        </div>
        <span class="text-[11px] text-slate-500 font-medium">Monitoring Gateway & Cloudflare/Google DNS</span>
    </div>

    <div class="bg-slate-900/90 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <span class="text-xs text-slate-400 font-bold block uppercase">Rata-rata Latency</span>
        <div class="text-2xl font-black text-cyan-400 font-mono mt-1">{{ $avgPing }} ms</div>
        <span class="text-[11px] text-slate-500 font-medium">Uji PING 3x Per Monitoring</span>
    </div>

    <div class="bg-slate-900/90 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <span class="text-xs text-slate-400 font-bold block uppercase">Rata-rata Packet Loss</span>
        <div class="text-2xl font-black {{ $avgLoss > 20 ? 'text-rose-400' : 'text-emerald-400' }} font-mono mt-1">{{ $avgLoss }}%</div>
        <span class="text-[11px] text-slate-500 font-medium">Threshold Warn: >20% | Crit: >50%</span>
    </div>
</div>

<!-- Filter & Log Table -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="p-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h3 class="font-extrabold text-white text-sm">Riwayat Uji PING & Packet Loss Internet</h3>
        <div class="flex items-center space-x-3">
            @if($selectedDeviceId)
                <button onclick="runManualPing({{ $selectedDeviceId }})" class="px-3.5 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
                    <i class="fa-solid fa-circle-play mr-1.5" id="pingIcon"></i> <span id="pingBtnText">Jalankan Uji Ping</span>
                </button>
            @endif
            <form action="{{ route('internet.index') }}" method="GET" id="deviceFilterForm">
                <select name="device_id" onchange="document.getElementById('deviceFilterForm').submit()" class="px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none">
                    <option value="">-- Pilih Router --</option>
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}" {{ $selectedDeviceId == $dev->id ? 'selected' : '' }}>{{ $dev->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3 px-6">Waktu Uji</th>
                    <th class="py-3 px-4">Perangkat Router</th>
                    <th class="py-3 px-4">Target Host</th>
                    <th class="py-3 px-4">Latency (ms)</th>
                    <th class="py-3 px-4">Packet Loss (%)</th>
                    <th class="py-3 px-4">Status Connection</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($monitors as $m)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3 px-6 font-mono text-slate-500">{{ $m->recorded_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3 px-4 font-bold text-white">{{ $m->device->name ?? '-' }}</td>
                        <td class="py-3 px-4 font-mono font-bold text-cyan-400">{{ $m->target_host }}</td>
                        <td class="py-3 px-4 font-mono text-slate-200">{{ $m->ping_ms }} ms</td>
                        <td class="py-3 px-4 font-mono font-bold {{ $m->packet_loss_pct > 20 ? 'text-rose-400' : 'text-emerald-400' }}">
                            {{ $m->packet_loss_pct }}%
                        </td>
                        <td class="py-3 px-4">
                            @if($m->status === 'ONLINE')
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">🟢 ONLINE</span>
                            @elseif($m->status === 'WARNING')
                                <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-400 font-bold text-[10px]">🟡 WARNING</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-400 font-bold text-[10px]">🔴 CRITICAL</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada riwayat SLA tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($monitors->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $monitors->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function runManualPing(deviceId) {
        const icon = document.getElementById('pingIcon');
        const text = document.getElementById('pingBtnText');
        
        icon.className = 'fa-solid fa-spinner fa-spin mr-1.5';
        text.innerText = 'Memproses Ping...';
        
        fetch('/internet/' + deviceId + '/ping', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            icon.className = 'fa-solid fa-circle-play mr-1.5';
            text.innerText = 'Jalankan Uji Ping';
            if (data.success) {
                alert('✓ Uji SLA Ping berhasil dijalankan!');
                window.location.reload();
            } else {
                alert('✗ Gagal melakukan Ping: ' + data.message);
            }
        })
        .catch(err => {
            icon.className = 'fa-solid fa-circle-play mr-1.5';
            text.innerText = 'Jalankan Uji Ping';
            alert('Terjadi kesalahan jaringan.');
        });
    }
</script>
@endpush

