@extends('layouts.app')

@section('title', 'Auto Configuration - NOC System')
@section('title_header', 'Otomatisasi Konfigurasi & Templates RouterOS')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Template Configurator Form -->
    <div class="lg:col-span-2 bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <h2 class="text-base font-bold text-white">Terapkan Template Konfigurasi RouterOS</h2>
            <p class="text-xs text-slate-400">Prosedur Aman: Backup ➔ Validate ➔ Preview ➔ Apply ➔ Rollback If Failed</p>
        </div>

        <form action="{{ route('configuration.apply') }}" method="POST" class="space-y-4" onsubmit="return confirm('Apakah Anda yakin ingin menerapkan perubahan konfigurasi ini ke router?')">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Pilih Perangkat Target *</label>
                <select name="device_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white">
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->ip }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Pilih Template Konfigurasi *</label>
                <select name="template_key" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white">
                    @foreach($templates as $key => $tmpl)
                        <option value="{{ $key }}">{{ $tmpl['name'] }} — {{ $tmpl['description'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Perintah Kustom Tambahan (Opsional)</label>
                <textarea name="custom_commands" rows="4" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs font-mono text-cyan-300" placeholder="/ip/firewall/filter/add action=drop chain=input..."></textarea>
            </div>

            <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                <a href="{{ route('configuration.diff') }}" class="px-4 py-2 bg-slate-800 text-slate-300 font-bold text-xs rounded-xl hover:bg-slate-700 transition">
                    <i class="fa-solid fa-code-compare mr-1"></i> Buka Side-by-Side Diff Viewer
                </a>
                <button type="submit" class="px-5 py-2.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                    Terapkan Konfigurasi Aman
                </button>
            </div>
        </form>
    </div>

    <!-- Predefined Templates Cards -->
    <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
        <h3 class="font-bold text-white text-sm flex items-center">
            <i class="fa-solid fa-layer-group text-cyan-400 mr-2"></i> Daftar Template Tersedia
        </h3>

        <div class="space-y-3">
            @foreach($templates as $key => $t)
                <div class="p-3 bg-slate-950 border border-slate-800 rounded-xl text-xs space-y-1">
                    <p class="font-bold text-white">{{ $t['name'] }}</p>
                    <p class="text-slate-400 text-[11px]">{{ $t['description'] }}</p>
                    <div class="bg-slate-900 p-2 rounded text-[10px] font-mono text-cyan-400 truncate">
                        {{ implode(' ; ', $t['commands']) }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
