@extends('layouts.app')

@section('title', 'Perangkat MikroTik - NOC System v7')
@section('title_header', 'Manajemen Perangkat MikroTik')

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

    .input-v7 {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.05);
        box-shadow: inset 0 2px 4px rgba(255,255,255,0.02);
        transition: all 0.3s;
    }
    .input-v7:focus {
        background: rgba(255,255,255,0.05);
        border-color: rgba(34, 211, 238, 0.5);
        box-shadow: inset 0 2px 4px rgba(255,255,255,0.02), 0 0 0 2px rgba(34, 211, 238, 0.1);
    }

    .btn-luxury {
        background: linear-gradient(135deg, #0e7490, #22d3ee);
        box-shadow: 0 10px 20px -5px rgba(6, 182, 212, 0.4);
        border: 1px solid rgba(34,211,238,0.3);
    }
    .btn-luxury:hover {
        background: linear-gradient(135deg, #0891b2, #06b6d4);
        box-shadow: 0 15px 25px -5px rgba(6, 182, 212, 0.5);
    }
</style>
@endpush

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-black text-transparent bg-clip-text bg-gradient-to-r from-white to-cyan-300 tracking-wide">Daftar Perangkat MikroTik</h2>
        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">Kelola kredensial dan monitoring multi-router</p>
    </div>
    <a href="{{ route('devices.create') }}" class="btn-luxury px-5 py-2.5 text-white font-black text-[10px] uppercase tracking-widest rounded-xl transition-all transform active:scale-95 flex items-center">
        <i class="fa-solid fa-plus mr-2"></i> Tambah Perangkat
    </a>
</div>

<!-- Search Bar -->
<div class="glass-card-v7 p-5 rounded-2xl" style="--card-accent: #8b5cf6;">
    <form action="{{ route('devices.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Nama, IP, Lokasi..." class="input-v7 w-full px-4 py-3 rounded-xl text-xs font-bold text-white focus:outline-none placeholder-slate-500">
        </div>
        <div>
            <select name="status" class="input-v7 w-full px-4 py-3 rounded-xl text-xs font-bold text-slate-300 focus:outline-none appearance-none">
                <option value="" class="bg-slate-900">-- Semua Status --</option>
                <option value="ONLINE" class="bg-slate-900" {{ request('status') === 'ONLINE' ? 'selected' : '' }}>ONLINE</option>
                <option value="WARNING" class="bg-slate-900" {{ request('status') === 'WARNING' ? 'selected' : '' }}>WARNING</option>
                <option value="CRITICAL" class="bg-slate-900" {{ request('status') === 'CRITICAL' ? 'selected' : '' }}>CRITICAL</option>
                <option value="OFFLINE" class="bg-slate-900" {{ request('status') === 'OFFLINE' ? 'selected' : '' }}>OFFLINE</option>
            </select>
        </div>
        <div class="flex items-center space-x-3 sm:col-span-2">
            <button type="submit" class="px-6 py-3 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 shadow-[0_5px_15px_-3px_rgba(139,92,246,0.4)] border border-purple-400/30 text-white text-[10px] uppercase tracking-widest font-black rounded-xl transition-all transform active:scale-95">
                <i class="fa-solid fa-magnifying-glass mr-2"></i> Filter
            </button>
            <a href="{{ route('devices.index') }}" class="px-6 py-3 bg-white/5 hover:bg-white/10 text-slate-300 hover:text-white border border-white/10 text-[10px] uppercase tracking-widest font-black rounded-xl transition-all">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Devices Grid Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mt-6">
    @forelse($devices as $dev)
        @php
            $accentColor = '#64748b'; // default UNKNOWN
            if($dev->status === 'ONLINE') $accentColor = '#10b981';
            elseif($dev->status === 'WARNING') $accentColor = '#fbbf24';
            elseif($dev->status === 'CRITICAL' || $dev->status === 'OFFLINE') $accentColor = '#f43f5e';
        @endphp
        <div class="glass-card-v7 rounded-3xl p-6 flex flex-col justify-between space-y-5" style="--card-accent: {{ $accentColor }};">
            <div>
                <div class="flex items-center justify-between mb-4 border-b border-white/5 pb-3">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-white/[0.05] border text-[9px] font-black tracking-widest shadow-lg
                        {{ $dev->status === 'ONLINE' ? 'text-emerald-400 border-emerald-500/30 shadow-emerald-500/20' : 
                          ($dev->status === 'OFFLINE' || $dev->status === 'CRITICAL' ? 'text-rose-400 border-rose-500/30 shadow-rose-500/20' : 'text-amber-400 border-amber-500/30 shadow-amber-500/20') }}">
                        @if($dev->status === 'ONLINE')
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span>
                        @elseif($dev->status === 'OFFLINE' || $dev->status === 'CRITICAL')
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5 shadow-[0_0_8px_#f43f5e]"></span>
                        @else
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                        @endif
                        {{ $dev->status }}
                    </span>
                    <span class="text-[9px] font-tech text-slate-500 tracking-widest uppercase">Last Seen: {{ $dev->last_seen ? $dev->last_seen->diffForHumans() : '-' }}</span>
                </div>

                <h3 class="font-black text-white text-lg truncate drop-shadow-[0_2px_4px_rgba(0,0,0,0.5)]">{{ $dev->name }}</h3>
                <p class="text-[11px] font-tech text-cyan-400 font-bold mb-4 drop-shadow-[0_0_5px_rgba(34,211,238,0.5)]"><i class="fa-solid fa-network-wired text-cyan-500 mr-2"></i> {{ $dev->ip }}:{{ $dev->port }}</p>

                <div class="grid grid-cols-3 gap-3 text-center py-3 bg-black/20 rounded-xl border border-white/5 shadow-inner">
                    <div class="border-r border-white/5">
                        <span class="text-[9px] text-slate-500 block uppercase font-black tracking-widest mb-1">CPU</span>
                        <span class="font-bold font-tech text-[11px] {{ $dev->cpu_load > 80 ? 'text-rose-400' : 'text-white' }}">{{ $dev->cpu_load }}%</span>
                    </div>
                    <div class="border-r border-white/5">
                        <span class="text-[9px] text-slate-500 block uppercase font-black tracking-widest mb-1">Memory</span>
                        <span class="font-bold font-tech text-[11px] {{ $dev->memory_usage > 85 ? 'text-rose-400' : 'text-slate-300' }}">{{ $dev->memory_usage }}%</span>
                    </div>
                    <div>
                        <span class="text-[9px] text-slate-500 block uppercase font-black tracking-widest mb-1">Disk</span>
                        <span class="font-bold font-tech text-[11px] text-slate-400">{{ $dev->disk_usage }}%</span>
                    </div>
                </div>

                <div class="mt-4 text-[10px] text-slate-400 space-y-2 font-bold uppercase tracking-wider">
                    <p class="flex items-center"><div class="w-6 text-center"><i class="fa-solid fa-location-dot text-slate-500"></i></div> <span class="text-white">{{ $dev->location ?? 'Unspecified' }}</span></p>
                    <p class="flex items-center"><div class="w-6 text-center"><i class="fa-solid fa-microchip text-slate-500"></i></div> <span>{{ $dev->model ?? '-' }} <span class="text-purple-400 font-tech ml-1">v{{ $dev->routeros_version ?? '-' }}</span></span></p>
                </div>
            </div>

            <div class="pt-4 border-t border-white/5 flex items-center justify-between">
                <a href="{{ route('devices.show', $dev->id) }}" class="px-4 py-2 bg-gradient-to-r from-cyan-500/20 to-blue-500/10 text-cyan-300 hover:from-cyan-500/30 hover:to-blue-500/20 border border-cyan-500/30 text-[9px] font-black uppercase tracking-widest rounded-lg transition-all shadow-[0_0_10px_rgba(34,211,238,0.1)]">
                    <i class="fa-solid fa-heart-pulse mr-1"></i> Health Detail
                </a>
                <div class="flex items-center space-x-2">
                    <a href="{{ route('devices.edit', $dev->id) }}" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-amber-400 bg-white/5 hover:bg-amber-500/10 border border-transparent hover:border-amber-500/30 rounded-lg transition-all">
                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                    </a>
                    <form action="{{ route('devices.destroy', $dev->id) }}" method="POST" onsubmit="return confirm('Hapus perangkat ini dari sistem NOC?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-rose-400 bg-white/5 hover:bg-rose-500/10 border border-transparent hover:border-rose-500/30 rounded-lg transition-all">
                            <i class="fa-solid fa-trash text-xs"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-1 md:col-span-2 lg:col-span-3 text-center py-16 text-slate-500 text-xs glass-card-v7 rounded-3xl flex flex-col items-center justify-center border-dashed border-white/10" style="--card-accent: #64748b;">
            <div class="w-16 h-16 rounded-full bg-white/5 flex items-center justify-center mb-4">
                <i class="fa-solid fa-server text-2xl text-slate-600"></i>
            </div>
            <p class="font-black uppercase tracking-widest text-[11px]">No Devices Discovered</p>
            <p class="text-[9px] mt-2">Belum ada perangkat MikroTik yang terdaftar di sistem.</p>
        </div>
    @endforelse
</div>

@if($devices->hasPages())
    <div class="pt-6">
        {{ $devices->links() }}
    </div>
@endif
@endsection
