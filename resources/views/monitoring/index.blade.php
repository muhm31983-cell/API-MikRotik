@extends('layouts.app')

@section('title', 'Monitoring Sessions - CyberITNet System')
@section('title_header', 'Monitoring Active Sessions')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Monitoring Sesi Active Hotspot</h2>
        <p class="text-xs text-slate-500">Perangkat pegawai yang saat ini terhubung & login ke jaringan WiFi MikroTik</p>
    </div>
    <div class="flex items-center space-x-2">
        <label class="flex items-center text-xs text-slate-600 bg-white border border-slate-200 px-3 py-1.5 rounded-xl cursor-pointer shadow-sm">
            <input type="checkbox" id="autoRefreshToggle" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500 mr-2">
            Auto Refresh (10 Detik)
        </label>
        <button onclick="fetchActiveUsers()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-indigo-600/30 transition flex items-center">
            <i class="fa-solid fa-rotate mr-1.5" id="refreshBtnIcon"></i> Refresh Data
        </button>
    </div>
</div>

<!-- MikroTik Router Connection Alert -->
@if(!$isOnline)
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center shadow-sm">
        <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg mr-3"></i>
        <div>
            <strong>Koneksi MikroTik Gagal:</strong> {{ $errorMessage }}<br>
            Silakan periksa halaman <a href="{{ route('mikrotik.index') }}" class="underline font-bold">Konfigurasi MikroTik</a>.
        </div>
    </div>
@endif

<!-- Live Users Table Card -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
        <div class="flex items-center space-x-2 text-xs font-semibold text-slate-700">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Total Online: <strong id="activeCount" class="text-indigo-600 font-bold text-sm">{{ count($activeUsers) }}</strong> Perangkat</span>
        </div>
        <span class="text-[11px] text-slate-400 font-mono" id="lastUpdatedText">Terakhir diperbarui: {{ now()->format('H:i:s') }} WIB</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3.5 px-6">Nama Pegawai</th>
                    <th class="py-3.5 px-4">Hotspot Username</th>
                    <th class="py-3.5 px-4">IP Address</th>
                    <th class="py-3.5 px-4">MAC Address</th>
                    <th class="py-3.5 px-4">Uptime (Lama Connect)</th>
                    <th class="py-3.5 px-4">Status Connection</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="monitoringTableBody">
                @forelse($activeUsers as $user)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3.5 px-6 font-bold text-slate-900 text-sm">
                            {{ $user['nama_pegawai'] }}
                            @if($user['is_registered'])
                                <span class="block text-[11px] font-normal text-slate-400">NIP: {{ $user['nip'] }} | Divisi: {{ $user['divisi'] }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono font-semibold text-indigo-600">
                            {{ $user['username'] }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700">
                            {{ $user['address'] }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-500">
                            {{ $user['mac_address'] }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-800">
                            <i class="fa-regular fa-clock text-slate-400 mr-1"></i> {{ $user['uptime'] }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> 🟢 Online
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                            <i class="fa-solid fa-wifi-slash text-3xl mb-2 text-slate-300"></i>
                            <p>Tidak ada pengguna aktif di Hotspot MikroTik saat ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let autoRefreshTimer = null;

    function fetchActiveUsers() {
        const icon = document.getElementById('refreshBtnIcon');
        if (icon) icon.classList.add('fa-spin');

        fetch('{{ route("monitoring.api") }}')
            .then(res => res.json())
            .then(res => {
                if (icon) icon.classList.remove('fa-spin');
                if (res.success) {
                    document.getElementById('activeCount').innerText = res.total;
                    document.getElementById('lastUpdatedText').innerText = 'Terakhir diperbarui: ' + res.timestamp + ' WIB';

                    const tbody = document.getElementById('monitoringTableBody');
                    if (res.data.length === 0) {
                        tbody.innerHTML = `
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                                    <i class="fa-solid fa-wifi-slash text-3xl mb-2 text-slate-300"></i>
                                    <p>Tidak ada pengguna aktif di Hotspot MikroTik saat ini.</p>
                                </td>
                            </tr>`;
                    } else {
                        let html = '';
                        res.data.forEach(user => {
                            html += `
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-3.5 px-6 font-bold text-slate-900 text-sm">
                                        ${user.nama_pegawai}
                                        ${user.is_registered ? `<span class="block text-[11px] font-normal text-slate-400">NIP: ${user.nip} | Divisi: ${user.divisi}</span>` : ''}
                                    </td>
                                    <td class="py-3.5 px-4 font-mono font-semibold text-indigo-600">${user.username}</td>
                                    <td class="py-3.5 px-4 font-mono text-slate-700">${user.address}</td>
                                    <td class="py-3.5 px-4 font-mono text-slate-500">${user.mac_address}</td>
                                    <td class="py-3.5 px-4 font-mono text-slate-800"><i class="fa-regular fa-clock text-slate-400 mr-1"></i> ${user.uptime}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> 🟢 Online
                                        </span>
                                    </td>
                                </tr>`;
                        });
                        tbody.innerHTML = html;
                    }
                }
            })
            .catch(err => {
                if (icon) icon.classList.remove('fa-spin');
            });
    }

    document.getElementById('autoRefreshToggle').addEventListener('change', function(e) {
        if (e.target.checked) {
            fetchActiveUsers();
            autoRefreshTimer = setInterval(fetchActiveUsers, 10000);
        } else {
            if (autoRefreshTimer) clearInterval(autoRefreshTimer);
        }
    });
</script>
@endpush
