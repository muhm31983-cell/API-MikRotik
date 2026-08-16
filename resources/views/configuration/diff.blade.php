@extends('layouts.app')

@section('title', 'Config Diff Viewer - NOC System')
@section('title_header', 'Perbandingan Perubahan Konfigurasi (Configuration Diff)')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('configuration.index') }}" class="px-3 py-1.5 bg-slate-800 text-slate-300 font-bold text-xs rounded-xl hover:bg-slate-700 transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Auto Config
        </a>
        <div class="flex items-center space-x-2 text-xs font-bold font-mono">
            <span class="px-2.5 py-1 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 rounded">+ {{ $diff['total_added'] }} Baris Ditambah</span>
            <span class="px-2.5 py-1 bg-rose-500/20 text-rose-400 border border-rose-500/30 rounded">- {{ $diff['total_removed'] }} Baris Dihapus</span>
        </div>
    </div>

    <!-- Side-by-Side Diff Panels -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Configuration BEFORE -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-3">
            <h3 class="font-extrabold text-white text-sm flex items-center">
                <i class="fa-solid fa-clock-rotate-left text-slate-400 mr-2"></i> Konfigurasi SEBELUM (Before)
            </h3>
            <pre class="bg-slate-950 p-4 rounded-xl text-xs font-mono text-slate-300 overflow-x-auto max-h-96 leading-relaxed">{{ $oldConfig }}</pre>
        </div>

        <!-- Configuration AFTER -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-3">
            <h3 class="font-extrabold text-white text-sm flex items-center">
                <i class="fa-solid fa-code text-cyan-400 mr-2"></i> Konfigurasi SESUDAH (After / Preview)
            </h3>
            <div class="bg-slate-950 p-4 rounded-xl text-xs font-mono overflow-x-auto max-h-96 leading-relaxed space-y-1">
                @foreach($diff['unmodified'] as $u)
                    <div class="text-slate-400">{{ $u }}</div>
                @endforeach
                @foreach($diff['added'] as $a)
                    <div class="bg-emerald-500/10 text-emerald-400 border-l-2 border-emerald-500 pl-2 font-bold">+ {{ $a }}</div>
                @endforeach
                @foreach($diff['removed'] as $r)
                    <div class="bg-rose-500/10 text-rose-400 border-l-2 border-rose-500 pl-2 font-bold line-through">- {{ $r }}</div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
