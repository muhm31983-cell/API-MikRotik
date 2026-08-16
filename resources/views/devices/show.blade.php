@extends('layouts.app')

@section('title', 'Detail Health Router - NOC System')
@section('title_header', 'Detail Kesehatan Router MikroTik')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('devices.index') }}" class="px-3 py-1.5 bg-slate-800 text-slate-300 font-bold text-xs rounded-xl hover:bg-slate-700 transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </a>
        <button onclick="testConnection({{ $device->id }})" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
            <i class="fa-solid fa-rotate mr-1.5" id="testSpin"></i> Test Connection & Poll Metrics
        </button>
    </div>

    <!-- Router Profile Card -->
    <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center">
                    <i class="fa-solid fa-router text-cyan-400 mr-2"></i> {{ $device->name }}
                </h2>
                <p class="text-xs font-mono text-cyan-400">IP: {{ $device->ip }}:{{ $device->port }} | Lokasi: {{ $device->location ?? '-' }}</p>
            </div>
            <div>
                <span class="px-3 py-1.5 rounded-full text-xs font-extrabold {{ $device->status === 'ONLINE' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30' }}">
                    STATUS: {{ $device->status }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                <span class="text-slate-500 block uppercase">CPU Load</span>
                <span class="text-lg font-black text-cyan-400 font-mono">{{ $device->cpu_load }}%</span>
            </div>
            <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                <span class="text-slate-500 block uppercase">Memory Usage</span>
                <span class="text-lg font-black text-purple-400 font-mono">{{ $device->memory_usage }}%</span>
            </div>
            <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                <span class="text-slate-500 block uppercase">Disk Usage</span>
                <span class="text-lg font-black text-slate-300 font-mono">{{ $device->disk_usage }}%</span>
            </div>
            <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                <span class="text-slate-500 block uppercase">Temperature</span>
                <span class="text-lg font-black text-amber-400 font-mono">{{ $device->temperature ? $device->temperature . ' °C' : 'N/A' }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs text-slate-400 pt-2">
            <div><span class="text-slate-500">Board Name:</span> <strong class="text-slate-200">{{ $device->board_name ?? '-' }}</strong></div>
            <div><span class="text-slate-500">Architecture:</span> <strong class="text-slate-200">{{ $device->model ?? '-' }}</strong></div>
            <div><span class="text-slate-500">RouterOS:</span> <strong class="text-slate-200">v{{ $device->routeros_version ?? '-' }}</strong></div>
            <div><span class="text-slate-500">Uptime:</span> <strong class="text-slate-200">{{ $device->uptime ?? '-' }}</strong></div>
        </div>
    </div>

    <!-- Active Interfaces Table -->
    <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-6 border-b border-slate-800">
            <h3 class="font-extrabold text-white text-sm">Daftar Antarmuka (Interfaces) Router</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <th class="py-3 px-6">Nama Interface</th>
                        <th class="py-3 px-4">Tipe</th>
                        <th class="py-3 px-4">MAC Address</th>
                        <th class="py-3 px-4">Status Link</th>
                        <th class="py-3 px-4">Kecepatan</th>
                        <th class="py-3 px-4">RX Bytes</th>
                        <th class="py-3 px-4">TX Bytes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($device->interfaces as $if)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-6 font-bold text-cyan-400 font-mono">{{ $if->name }}</td>
                            <td class="py-3 px-4 text-slate-400 uppercase">{{ $if->type }}</td>
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $if->mac_address ?? '-' }}</td>
                            <td class="py-3 px-4">
                                @if($if->status === 'UP')
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">🟢 UP</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-400 font-bold text-[10px]">🔴 DOWN</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-300">{{ $if->speed ?? '1 Gbps' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ number_format($if->rx_byte) }} B</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ number_format($if->tx_byte) }} B</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">Belum ada data interface tersimpan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Clients Tabs -->
    <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden mt-6">
        <div class="p-6 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-extrabold text-white text-sm">Klien & Pengguna Aktif (Active Clients)</h3>
                <p class="text-[11px] text-slate-400">Total terdeteksi: {{ $clients['total_clients'] ?? 0 }} klien</p>
            </div>
            <!-- Tabs Headers -->
            <div class="flex bg-slate-950 p-1 rounded-xl border border-slate-800/80 text-[11px] font-bold">
                <button onclick="switchTab('hotspot')" id="tab-btn-hotspot" class="px-3 py-1.5 rounded-lg text-cyan-400 bg-slate-900 shadow transition">
                    Hotspot Aktif ({{ $clients['hotspot_count'] ?? 0 }})
                </button>
                <button onclick="switchTab('dhcp')" id="tab-btn-dhcp" class="px-3 py-1.5 rounded-lg text-slate-400 hover:text-slate-200 transition">
                    DHCP Leases ({{ $clients['dhcp_count'] ?? 0 }})
                </button>
                <button onclick="switchTab('ppp')" id="tab-btn-ppp" class="px-3 py-1.5 rounded-lg text-slate-400 hover:text-slate-200 transition">
                    PPP Aktif ({{ $clients['ppp_count'] ?? 0 }})
                </button>
            </div>
        </div>

        <!-- Tab: Hotspot Aktif -->
        <div id="tab-content-hotspot" class="tab-content overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <th class="py-3 px-6">Username</th>
                        <th class="py-3 px-4">IP Address</th>
                        <th class="py-3 px-4">MAC Address</th>
                        <th class="py-3 px-4">Uptime</th>
                        <th class="py-3 px-4">Data RX</th>
                        <th class="py-3 px-4">Data TX</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($clients['hotspot'] ?? [] as $hs)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-6 font-bold text-white font-mono">{{ $hs['user'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-cyan-400">{{ $hs['address'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ $hs['mac-address'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-300">{{ $hs['uptime'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ number_format((int)($hs['bytes-in'] ?? 0)) }} B</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ number_format((int)($hs['bytes-out'] ?? 0)) }} B</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">Tidak ada user hotspot aktif saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tab: DHCP Lease -->
        <div id="tab-content-dhcp" class="tab-content hidden overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <th class="py-3 px-6">Host Name</th>
                        <th class="py-3 px-4">IP Address</th>
                        <th class="py-3 px-4">MAC Address</th>
                        <th class="py-3 px-4">Status Lease</th>
                        <th class="py-3 px-4">Komentar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($clients['dhcp'] ?? [] as $dh)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-6 font-bold text-white font-mono">{{ $dh['host-name'] ?? '(Tidak Diketahui)' }}</td>
                            <td class="py-3 px-4 font-mono text-cyan-400">{{ $dh['address'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ $dh['mac-address'] ?? '-' }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 uppercase">{{ $dh['status'] ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4 text-slate-400">{{ $dh['comment'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">Tidak ada lease DHCP terdaftar saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tab: PPP Aktif -->
        <div id="tab-content-ppp" class="tab-content hidden overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <th class="py-3 px-6">Username / Name</th>
                        <th class="py-3 px-4">Service</th>
                        <th class="py-3 px-4">Caller ID (MAC/Phone)</th>
                        <th class="py-3 px-4">IP Address</th>
                        <th class="py-3 px-4">Uptime</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($clients['ppp'] ?? [] as $ppp)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-6 font-bold text-white font-mono">{{ $ppp['name'] ?? '-' }}</td>
                            <td class="py-3 px-4 uppercase text-slate-400 font-mono">{{ $ppp['service'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ $ppp['caller-id'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-cyan-400">{{ $ppp['address'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-300">{{ $ppp['uptime'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">Tidak ada klien PPP aktif saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function testConnection(id) {
        const icon = document.getElementById('testSpin');
        icon.classList.add('fa-spin');
        fetch('/devices/' + id + '/test', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            icon.classList.remove('fa-spin');
            if (data.success) {
                alert('✓ Device connection test & metric polling success!');
                window.location.reload();
            } else {
                alert('✗ Poll failed: ' + data.message);
            }
        })
        .catch(err => {
            icon.classList.remove('fa-spin');
            alert('Gagal menguji koneksi router.');
        });
    }

    function switchTab(tab) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        
        // Show selected tab content
        document.getElementById('tab-content-' + tab).classList.remove('hidden');
        
        // Reset button styles
        const tabs = ['hotspot', 'dhcp', 'ppp'];
        tabs.forEach(t => {
            const btn = document.getElementById('tab-btn-' + t);
            if (t === tab) {
                btn.className = 'px-3 py-1.5 rounded-lg text-cyan-400 bg-slate-900 shadow transition';
            } else {
                btn.className = 'px-3 py-1.5 rounded-lg text-slate-400 hover:text-slate-200 transition';
            }
        });
    }
</script>
@endpush

