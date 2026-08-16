@extends('layouts.app')

@section('title', 'Laporan Network NOC - NOC System')
@section('title_header', 'Laporan & Rekapitulasi Jaringan NOC')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Laporan Kinerja & Insiden Jaringan</h2>
        <p class="text-xs text-slate-400">Rekapitulasi kesehatan router, tiket gangguan, dan alert log</p>
    </div>
    <div class="flex items-center space-x-2">
        <a href="{{ route('reports.export.csv', request()->all()) }}" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
            <i class="fa-solid fa-file-excel mr-1.5"></i> Export CSV
        </a>
        <a href="{{ route('reports.export.pdf', request()->all()) }}" target="_blank" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
            <i class="fa-solid fa-file-pdf mr-1.5"></i> Export PDF
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
    <form action="{{ route('reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Tanggal Selesai</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-filter mr-1"></i> Tampilkan Laporan
            </button>
        </div>
    </form>
</div>

<!-- Metrics Bar -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
    <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800">
        <span class="text-xs text-slate-400 block">Total Insiden</span>
        <span class="text-2xl font-black text-white">{{ $totalIncidents }}</span>
    </div>
    <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800">
        <span class="text-xs text-slate-400 block">Insiden Selesai</span>
        <span class="text-2xl font-black text-emerald-400">{{ $resolvedIncidents }}</span>
    </div>
    <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800">
        <span class="text-xs text-slate-400 block">Total Alert Log</span>
        <span class="text-2xl font-black text-amber-400">{{ $totalAlerts }}</span>
    </div>
    <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800">
        <span class="text-xs text-slate-400 block">Ancaman Keamanan</span>
        <span class="text-2xl font-black text-rose-400">{{ $totalThreats }}</span>
    </div>
</div>

<!-- Incident Summary Table -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="p-6 border-b border-slate-800">
        <h3 class="font-extrabold text-white text-sm">Rekapitulasi Tiket Insiden Periode {{ date('d/m/Y', strtotime($startDate)) }} s/d {{ date('d/m/Y', strtotime($endDate)) }}</h3>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Kode Tiket</th>
                    <th class="py-3.5 px-4">Perangkat Router</th>
                    <th class="py-3.5 px-6">Judul Insiden</th>
                    <th class="py-3.5 px-4">Severity</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4">Waktu Deteksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($incidents as $inc)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-mono font-bold text-cyan-400">{{ $inc->incident_code }}</td>
                        <td class="py-3.5 px-4 font-bold text-white">{{ $inc->device->name ?? '-' }}</td>
                        <td class="py-3.5 px-6 text-slate-200">{{ $inc->title }}</td>
                        <td class="py-3.5 px-4 font-bold text-rose-400">{{ $inc->severity }}</td>
                        <td class="py-3.5 px-4 font-bold text-slate-300">{{ $inc->status }}</td>
                        <td class="py-3.5 px-4 font-mono text-slate-400">{{ $inc->detected_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-500 text-xs">Tidak ada data insiden untuk periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
