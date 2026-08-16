@extends('layouts.app')

@section('title', 'Perangkat MikroTik - NOC System')
@section('title_header', 'Manajemen Perangkat MikroTik')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Daftar Perangkat MikroTik</h2>
        <p class="text-xs text-slate-400">Kelola kredensial dan monitoring multi-router</p>
    </div>
    <a href="{{ route('devices.create') }}" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md shadow-cyan-600/30 transition flex items-center">
        <i class="fa-solid fa-plus mr-1.5"></i> Tambah Perangkat
    </a>
</div>

<!-- Search Bar -->
<div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
    <form action="{{ route('devices.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
        <div>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Nama, IP, Lokasi..." class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500">
        </div>
        <div>
            <select name="status" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-cyan-500">
                <option value="">-- Semua Status --</option>
                <option value="ONLINE" {{ request('status') === 'ONLINE' ? 'selected' : '' }}>ONLINE</option>
                <option value="WARNING" {{ request('status') === 'WARNING' ? 'selected' : '' }}>WARNING</option>
                <option value="CRITICAL" {{ request('status') === 'CRITICAL' ? 'selected' : '' }}>CRITICAL</option>
                <option value="OFFLINE" {{ request('status') === 'OFFLINE' ? 'selected' : '' }}>OFFLINE</option>
            </select>
        </div>
        <div class="flex items-center space-x-2 sm:col-span-2">
            <button type="submit" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Filter
            </button>
            <a href="{{ route('devices.index') }}" class="px-4 py-2 bg-slate-950 hover:bg-slate-900 text-slate-400 text-xs font-semibold rounded-xl border border-slate-800 transition">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Devices Grid Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse($devices as $dev)
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl flex flex-col justify-between space-y-4">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $dev->status === 'ONLINE' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($dev->status === 'OFFLINE' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30') }}">
                        {{ $dev->status }}
                    </span>
                    <span class="text-[10px] font-mono text-slate-500">Last Seen: {{ $dev->last_seen ? $dev->last_seen->diffForHumans() : '-' }}</span>
                </div>

                <h3 class="font-extrabold text-white text-base truncate">{{ $dev->name }}</h3>
                <p class="text-xs font-mono text-cyan-400 font-bold mb-3"><i class="fa-solid fa-network-wired text-slate-500 mr-1"></i> {{ $dev->ip }}:{{ $dev->port }}</p>

                <div class="grid grid-cols-3 gap-2 text-center text-xs py-2 bg-slate-950/60 rounded-xl border border-slate-800/80">
                    <div>
                        <span class="text-[10px] text-slate-500 block uppercase">CPU</span>
                        <span class="font-bold font-mono text-white">{{ $dev->cpu_load }}%</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-500 block uppercase">Memory</span>
                        <span class="font-bold font-mono text-slate-300">{{ $dev->memory_usage }}%</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-500 block uppercase">Disk</span>
                        <span class="font-bold font-mono text-slate-400">{{ $dev->disk_usage }}%</span>
                    </div>
                </div>

                <div class="mt-3 text-xs text-slate-400 space-y-1">
                    <p><i class="fa-solid fa-location-dot w-4 text-center text-slate-500"></i> Lokasi: {{ $dev->location ?? 'Unspecified' }}</p>
                    <p><i class="fa-solid fa-microchip w-4 text-center text-slate-500"></i> Model: {{ $dev->model ?? '-' }} (ROS {{ $dev->routeros_version ?? '-' }})</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                <a href="{{ route('devices.show', $dev->id) }}" class="px-3 py-1.5 bg-cyan-600/20 text-cyan-300 hover:bg-cyan-600/30 border border-cyan-500/30 text-xs font-bold rounded-lg transition">
                    <i class="fa-solid fa-heart-pulse mr-1"></i> Health Detail
                </a>
                <div class="flex items-center space-x-1">
                    <a href="{{ route('devices.edit', $dev->id) }}" class="p-1.5 text-slate-400 hover:text-amber-400 hover:bg-slate-800 rounded-lg transition">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </a>
                    <form action="{{ route('devices.destroy', $dev->id) }}" method="POST" onsubmit="return confirm('Hapus perangkat ini dari sistem NOC?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg transition">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-3 text-center py-12 text-slate-500 text-xs bg-slate-900 border border-slate-800 rounded-2xl">
            Belum ada perangkat MikroTik terdaftar.
        </div>
    @endforelse
</div>

@if($devices->hasPages())
    <div class="pt-4">
        {{ $devices->links() }}
    </div>
@endif
@endsection
