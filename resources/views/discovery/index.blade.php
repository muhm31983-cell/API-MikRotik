@extends('layouts.app')

@section('title', 'Auto Discovery - NOC System')
@section('title_header', 'Auto Discovery Perangkat MikroTik')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Forms Column -->
        <div class="space-y-6">
            <!-- IP Scan Form -->
            <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
                <h3 class="font-extrabold text-white text-sm flex items-center">
                    <i class="fa-solid fa-radar text-cyan-400 mr-2"></i> Scan Range IP Jaringan
                </h3>
                <p class="text-[11px] text-slate-400">Scan soket API (Port 8728) secara aman tanpa menggangu kestabilan jaringan.</p>

                <form action="{{ route('discovery.scan') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold text-slate-300 uppercase mb-1">IP Range *</label>
                        <input type="text" name="ip_range" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white font-mono focus:outline-none focus:border-cyan-500" placeholder="192.168.10.1-192.168.10.254">
                        <span class="text-[9px] text-slate-500 mt-1 block">Maksimal 254 IP per pemindaian</span>
                    </div>

                    <button type="submit" class="w-full py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center">
                        <i class="fa-solid fa-radar mr-2"></i> Jalankan Auto Discovery
                    </button>
                </form>
            </div>

            <!-- Neighbor Discovery Form (MNDP) -->
            <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
                <h3 class="font-extrabold text-white text-sm flex items-center">
                    <i class="fa-solid fa-diagram-project text-indigo-400 mr-2"></i> Scan Perangkat Tetangga (MNDP)
                </h3>
                <p class="text-[11px] text-slate-400">Baca tabel tetangga MikroTik (MNDP/LLDP) dari router induk untuk mendeteksi perangkat terhubung.</p>

                <form action="{{ route('discovery.neighbors') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold text-slate-300 uppercase mb-1">Pilih Router Induk *</label>
                        <select name="device_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500">
                            <option value="">-- Pilih Router Induk --</option>
                            @foreach($devices as $dev)
                                <option value="{{ $dev->id }}" {{ (isset($selectedDevice) && $selectedDevice->id == $dev->id) ? 'selected' : '' }}>{{ $dev->name }} ({{ $dev->ip }})</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass-location mr-2"></i> Cari Perangkat Tetangga
                    </button>
                </form>
            </div>
        </div>

        <!-- Scan History / Results Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Neighbors scan results if present -->
            @if(isset($neighbors))
                <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
                    <div class="p-6 border-b border-slate-800 flex justify-between items-center bg-indigo-950/20">
                        <div>
                            <h3 class="font-extrabold text-white text-sm">Hasil Deteksi Tetangga Router: {{ $selectedDevice->name }}</h3>
                            <p class="text-[10px] text-indigo-300">Ditemukan {{ count($neighbors) }} perangkat yang terhubung langsung.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                                    <th class="py-3 px-6">Identitas Router</th>
                                    <th class="py-3 px-4">Alamat IP</th>
                                    <th class="py-3 px-4">MAC Address</th>
                                    <th class="py-3 px-4">Model/Tipe</th>
                                    <th class="py-3 px-4">Port Lokal</th>
                                    <th class="py-3 px-6 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @forelse($neighbors as $neighbor)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3.5 px-6 font-bold text-white">{{ $neighbor['identity'] }}</td>
                                        <td class="py-3.5 px-4 font-mono text-cyan-400 font-bold">{{ $neighbor['ip'] }}</td>
                                        <td class="py-3.5 px-4 font-mono text-slate-400">{{ $neighbor['mac_address'] ?: '-' }}</td>
                                        <td class="py-3.5 px-4">
                                            <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px]">{{ $neighbor['board'] }}</span>
                                        </td>
                                        <td class="py-3.5 px-4 font-mono text-slate-500">{{ $neighbor['interface'] }}</td>
                                        <td class="py-3.5 px-6 text-center">
                                            <form action="{{ route('discovery.neighbors.import') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="parent_device_id" value="{{ $selectedDevice->id }}">
                                                <input type="hidden" name="ip" value="{{ $neighbor['ip'] }}">
                                                <input type="hidden" name="name" value="{{ $neighbor['identity'] }}">
                                                <input type="hidden" name="port" value="8728">
                                                <input type="hidden" name="location" value="MNDP via {{ $selectedDevice->name }} ({{ $neighbor['interface'] }})">
                                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[10px] font-bold transition flex items-center mx-auto">
                                                    <i class="fa-solid fa-file-import mr-1"></i> Import & Connect
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-slate-500">Tidak ada perangkat tetangga yang terdeteksi dengan IP.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Discovery Logs Table -->
            <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
                <div class="p-6 border-b border-slate-800">
                    <h3 class="font-extrabold text-white text-sm">Riwayat Pemindaian Auto Discovery</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                                <th class="py-3 px-6">Waktu Scan</th>
                                <th class="py-3 px-4">IP Range Target</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Jumlah Ditemukan</th>
                                <th class="py-3 px-4">Dijalankan Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($discoveries as $disc)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-3.5 px-6 font-mono text-slate-400">{{ $disc->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">{{ $disc->ip_range }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">{{ $disc->status }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono font-extrabold text-white">{{ $disc->discovered_count }} Router</td>
                                    <td class="py-3.5 px-4 text-slate-400">{{ $disc->runner->name ?? 'System' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-500">Belum ada riwayat pemindaian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
