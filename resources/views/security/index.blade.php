@extends('layouts.app')

@section('title', 'Security & Anomaly - NOC System')
@section('title_header', 'Monitoring Keamanan & Deteksi Ancaman Jaringan')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Log Deteksi Potensi Ancaman (Security Anomaly)</h2>
        <p class="text-xs text-slate-400">Deteksi pola login gagal berulang, port scan, dan firewall drop spike</p>
    </div>
</div>

<!-- Threat Logs Table -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Waktu Deteksi</th>
                    <th class="py-3.5 px-4">Perangkat Router</th>
                    <th class="py-3.5 px-4">Tipe Ancaman</th>
                    <th class="py-3.5 px-4">IP Sumber</th>
                    <th class="py-3.5 px-4">Severity</th>
                    <th class="py-3.5 px-6">Deskripsi & Rekomendasi Mitigasi</th>
                    <th class="py-3.5 px-4">Status Review</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($threats as $thr)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-mono text-slate-400">{{ $thr->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3.5 px-4 font-bold text-white">{{ $thr->device->name ?? '-' }}</td>
                        <td class="py-3.5 px-4 font-bold text-amber-400">{{ $thr->threat_type }}</td>
                        <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">{{ $thr->source_ip ?? 'Unknown' }}</td>
                        <td class="py-3.5 px-4 font-bold text-rose-400">{{ $thr->severity }}</td>
                        <td class="py-3.5 px-6 text-slate-300">
                            <p>{{ $thr->description }}</p>
                            <span class="block text-[10px] text-cyan-400 mt-1 font-mono">{{ $thr->action_taken }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-bold">
                            <form action="{{ route('security.update-status', $thr->id) }}" method="POST">
                                @csrf
                                <select name="status" onchange="this.form.submit()" class="px-2 py-1 bg-slate-950 border border-slate-800 text-[10px] font-bold text-slate-300 rounded focus:outline-none">
                                    <option value="UNREVIEWED" {{ $thr->status === 'UNREVIEWED' ? 'selected' : '' }}>UNREVIEWED</option>
                                    <option value="CONFIRMED" {{ $thr->status === 'CONFIRMED' ? 'selected' : '' }}>CONFIRMED</option>
                                    <option value="MITIGATED" {{ $thr->status === 'MITIGATED' ? 'selected' : '' }}>MITIGATED</option>
                                    <option value="FALSE_POSITIVE" {{ $thr->status === 'FALSE_POSITIVE' ? 'selected' : '' }}>FALSE POSITIVE</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-500 text-xs">
                            <i class="fa-solid fa-shield-check text-3xl text-emerald-500 mb-2"></i>
                            <p>Tidak ada ancaman keamanan terdeteksi saat ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($threats->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $threats->links() }}
        </div>
    @endif
</div>
@endsection
