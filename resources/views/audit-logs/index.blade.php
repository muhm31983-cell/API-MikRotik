@extends('layouts.app')

@section('title', 'Audit Logs - NOC System')
@section('title_header', 'Catatan Aktivitas Sistem (Audit Logs)')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Log Audit Jejak Aktivitas Administrator</h2>
        <p class="text-xs text-slate-400">Pencatatan riwayat aksi konfigurasi, user, alert, dan backup</p>
    </div>
</div>

<!-- Table Audit Logs -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Waktu Action</th>
                    <th class="py-3.5 px-4">User</th>
                    <th class="py-3.5 px-4">IP Address</th>
                    <th class="py-3.5 px-4">Modul</th>
                    <th class="py-3.5 px-4">Aksi / Command</th>
                    <th class="py-3.5 px-4">Router Target</th>
                    <th class="py-3.5 px-4">Hasil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($logs as $l)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-mono text-slate-400">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3.5 px-4 font-bold text-white">{{ $l->user_name ?? 'System' }}</td>
                        <td class="py-3.5 px-4 font-mono text-cyan-400">{{ $l->ip_address ?? '127.0.0.1' }}</td>
                        <td class="py-3.5 px-4 text-slate-300 font-semibold uppercase">{{ $l->module }}</td>
                        <td class="py-3.5 px-4 font-mono text-amber-400 font-bold">{{ $l->action }}</td>
                        <td class="py-3.5 px-4 font-semibold text-white">{{ $l->device->name ?? '-' }}</td>
                        <td class="py-3.5 px-4 font-bold">
                            @if($l->result === 'SUCCESS')
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">SUCCESS</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-400 font-bold text-[10px]">FAILED</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-500 text-xs">Belum ada catatan audit log tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
