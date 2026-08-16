@extends('layouts.app')

@section('title', 'Topologi Jaringan - NOC System')
@section('title_header', 'Visualisasi Topologi Jaringan NOC')

@section('content')
<div class="bg-slate-900/90 border border-slate-800 p-6 rounded-2xl shadow-xl space-y-6">
    <div class="flex items-center justify-between border-b border-slate-800 pb-4">
        <div>
            <h2 class="text-base font-bold text-white">Hirarki & Visualisasi Node Jaringan</h2>
            <p class="text-xs text-slate-400">Internet ➔ Modem ➔ MikroTik Router ➔ Switch / AP ➔ Client</p>
        </div>
        <div class="flex items-center space-x-3 text-xs font-bold">
            <span class="px-2 py-1 rounded bg-emerald-500/20 text-emerald-400">🟢 Normal</span>
            <span class="px-2 py-1 rounded bg-amber-500/20 text-amber-400">🟡 Warning</span>
            <span class="px-2 py-1 rounded bg-rose-500/20 text-rose-400">🔴 Critical / Offline</span>
        </div>
    </div>

    <!-- Visual Interactive Hierarchy Map -->
    <div class="flex flex-col items-center space-y-8 py-8">
        <!-- Tier 1: Cloud Internet -->
        <div class="flex flex-col items-center">
            <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-sky-500 to-blue-600 flex items-center justify-center text-white text-3xl shadow-xl shadow-sky-500/30">
                <i class="fa-solid fa-cloud"></i>
            </div>
            <span class="mt-2 font-bold text-white text-xs">Public Internet (ISP)</span>
            <span class="text-[10px] text-emerald-400 font-mono">🟢 Gateway Online</span>
        </div>

        <div class="w-0.5 h-10 bg-cyan-500"></div>

        <!-- Tier 2: Modem WAN -->
        <div class="flex flex-col items-center">
            <div class="w-16 h-16 rounded-xl bg-slate-800 border-2 border-cyan-500 flex items-center justify-center text-cyan-400 text-2xl shadow-lg">
                <i class="fa-solid fa-network-wired"></i>
            </div>
            <span class="mt-1.5 font-semibold text-slate-200 text-xs">Modem / ONT Fiber</span>
        </div>

        <div class="w-0.5 h-10 bg-cyan-500"></div>

        <!-- Tier 3: MikroTik Routers Group -->
        <div class="w-full">
            <h4 class="text-center text-xs font-extrabold uppercase text-slate-500 tracking-wider mb-4">Core & Branch Routers</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($devices as $dev)
                    <div class="p-4 rounded-2xl bg-slate-950 border-2 {{ $dev->status === 'ONLINE' ? 'border-emerald-500/50 shadow-emerald-500/10' : ($dev->status === 'OFFLINE' ? 'border-rose-500/50 shadow-rose-500/10' : 'border-amber-500/50 shadow-amber-500/10') }} shadow-xl flex flex-col items-center text-center space-y-2">
                        <div class="w-12 h-12 rounded-xl {{ $dev->status === 'ONLINE' ? 'bg-emerald-500/20 text-emerald-400' : ($dev->status === 'OFFLINE' ? 'bg-rose-500/20 text-rose-400' : 'bg-amber-500/20 text-amber-400') }} flex items-center justify-center text-xl">
                            <i class="fa-solid fa-router"></i>
                        </div>
                        <h5 class="font-bold text-white text-xs truncate w-full">{{ $dev->name }}</h5>
                        <p class="font-mono text-[11px] text-cyan-400">{{ $dev->ip }}</p>
                        <span class="px-2 py-0.5 rounded text-[9px] font-extrabold {{ $dev->status === 'ONLINE' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }}">
                            {{ $dev->status }}
                        </span>
                        <div class="w-full border-t border-slate-800 pt-2 text-[10px] text-slate-500 flex justify-between">
                            <span>CPU: {{ $dev->cpu_load }}%</span>
                            <span>Mem: {{ $dev->memory_usage }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="w-0.5 h-10 bg-slate-700"></div>

        <!-- Tier 4: Access Switches & WiFi APs -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                <i class="fa-solid fa-server text-indigo-400 text-lg mb-1"></i>
                <p class="font-bold text-slate-200">Switch Access HQ</p>
                <span class="text-[10px] text-emerald-400">🟢 24 Ports UP</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                <i class="fa-solid fa-wifi text-sky-400 text-lg mb-1"></i>
                <p class="font-bold text-slate-200">AP Wireless Hotspot</p>
                <span class="text-[10px] text-emerald-400">🟢 Active Clients</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                <i class="fa-solid fa-server text-purple-400 text-lg mb-1"></i>
                <p class="font-bold text-slate-200">Switch Gudang</p>
                <span class="text-[10px] text-emerald-400">🟢 8 Ports UP</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                <i class="fa-solid fa-laptop text-slate-400 text-lg mb-1"></i>
                <p class="font-bold text-slate-200">End-User Clients</p>
                <span class="text-[10px] text-slate-400">DHCP / Hotspot</span>
            </div>
        </div>
    </div>
</div>
@endsection
