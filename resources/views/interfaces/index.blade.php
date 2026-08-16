@extends('layouts.app')

@section('title', 'Monitoring Interfaces - NOC System')
@section('title_header', 'Monitoring Antarmuka Jaringan (Interfaces)')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Interface Status & Statistics</h2>
        <p class="text-xs text-slate-400">Pantau status antarmuka fisik, RX/TX bytes, dan error counters</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
    <form action="{{ route('interfaces.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
        <div>
            <select name="device_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-cyan-500">
                <option value="">-- Semua Router --</option>
                @foreach($devices as $dev)
                    <option value="{{ $dev->id }}" {{ request('device_id') == $dev->id ? 'selected' : '' }}>{{ $dev->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <select name="status" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-cyan-500">
                <option value="">-- Semua Status --</option>
                <option value="UP" {{ request('status') === 'UP' ? 'selected' : '' }}>UP</option>
                <option value="DOWN" {{ request('status') === 'DOWN' ? 'selected' : '' }}>DOWN</option>
            </select>
        </div>
        <div>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama interface (ether1)..." class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500">
        </div>
        <div class="flex items-center space-x-2">
            <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-filter mr-1"></i> Filter
            </button>
            <a href="{{ route('interfaces.index') }}" class="px-3 py-2 bg-slate-950 text-slate-400 text-xs font-semibold rounded-xl border border-slate-800 transition">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Table Interfaces -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3 px-6">Perangkat Router</th>
                    <th class="py-3 px-4">Nama Interface</th>
                    <th class="py-3 px-4">Status Link</th>
                    <th class="py-3 px-4">Tipe</th>
                    <th class="py-3 px-4">MAC Address</th>
                    <th class="py-3 px-4">RX Packets / Bytes</th>
                    <th class="py-3 px-4">TX Packets / Bytes</th>
                    <th class="py-3 px-4">Errors / Drops</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($interfaces as $if)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-bold text-white">
                            {{ $if->device->name ?? '-' }}
                            <span class="block text-[10px] text-cyan-400 font-mono font-normal">{{ $if->device->ip ?? '' }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-extrabold text-cyan-300">{{ $if->name }}</td>
                        <td class="py-3.5 px-4">
                            @if($if->status === 'UP')
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 font-extrabold text-[10px]">🟢 UP</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/30 font-extrabold text-[10px]">🔴 DOWN</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-400 uppercase font-mono">{{ $if->type }}</td>
                        <td class="py-3.5 px-4 font-mono text-slate-500">{{ $if->mac_address ?? '-' }}</td>
                        <td class="py-3.5 px-4 font-mono text-slate-300">
                            {{ number_format($if->rx_packet) }} pkts<br>
                            <span class="text-slate-500 text-[10px]">{{ number_format($if->rx_byte) }} B</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-300">
                            {{ number_format($if->tx_packet) }} pkts<br>
                            <span class="text-slate-500 text-[10px]">{{ number_format($if->tx_byte) }} B</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-400">
                            RX Err: {{ $if->rx_error }}<br>
                            TX Err: {{ $if->tx_error }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-500 text-xs">Tidak ada data antarmuka jaringan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($interfaces->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $interfaces->links() }}
        </div>
    @endif
</div>
@endsection
