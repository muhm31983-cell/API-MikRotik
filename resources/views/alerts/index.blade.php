@extends('layouts.app')

@section('title', 'Alert System - NOC System')
@section('title_header', 'Manajemen Alert & Peringatan NOC')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Daftar Alert System</h2>
        <p class="text-xs text-slate-400">Notifikasi peringatan ambang batas sistem secara real-time</p>
    </div>
    <a href="{{ route('alert-rules.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 transition flex items-center">
        <i class="fa-solid fa-sliders mr-1.5"></i> Pengaturan Alert Rules
    </a>
</div>

<!-- Table Alerts -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Waktu Event</th>
                    <th class="py-3.5 px-4">Perangkat Router</th>
                    <th class="py-3.5 px-4">Keparahan (Severity)</th>
                    <th class="py-3.5 px-6">Pesan Alert</th>
                    <th class="py-3.5 px-4">Status Alert</th>
                    <th class="py-3.5 px-6 text-center">Aksi Response</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($alerts as $alt)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-mono text-slate-400">{{ $alt->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3.5 px-4 font-bold text-white">{{ $alt->device->name ?? '-' }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $alt->severity === 'CRITICAL' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : ($alt->severity === 'HIGH' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-sky-500/20 text-sky-400 border border-sky-500/30') }}">
                                {{ $alt->severity }}
                            </span>
                        </td>
                        <td class="py-3.5 px-6 font-medium text-slate-200">{{ $alt->message }}</td>
                        <td class="py-3.5 px-4 font-bold">
                            @if($alt->status === 'OPEN')
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-400 border border-rose-500/30">OPEN</span>
                            @elseif($alt->status === 'ACKNOWLEDGED')
                                <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-400 border border-amber-500/30">ACKNOWLEDGED</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">RESOLVED</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-6 text-center">
                            @if($alt->status === 'OPEN')
                                <form action="{{ route('alerts.acknowledge', $alt->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 bg-amber-600/20 text-amber-300 hover:bg-amber-600/30 border border-amber-500/30 rounded-lg font-bold text-[10px] transition">
                                        [ ACKNOWLEDGE ]
                                    </button>
                                </form>
                            @elseif($alt->status === 'ACKNOWLEDGED')
                                <form action="{{ route('alerts.resolve', $alt->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 bg-emerald-600/20 text-emerald-300 hover:bg-emerald-600/30 border border-emerald-500/30 rounded-lg font-bold text-[10px] transition">
                                        [ RESOLVE ]
                                    </button>
                                </form>
                            @else
                                <span class="text-slate-500 text-[11px]">- Selesai -</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-500 text-xs">Belum ada alert tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($alerts->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $alerts->links() }}
        </div>
    @endif
</div>
@endsection
