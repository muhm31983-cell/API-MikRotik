@extends('layouts.app')

@section('title', 'Integrasi RouterOS - CyberITNet System')
@section('title_header', 'Konfigurasi API RouterOS')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Konfigurasi MikroTik -->
    <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pengaturan Akses RouterOS API</h2>
                <p class="text-xs text-slate-500">Konfigurasikan IP address dan kredensial akun API MikroTik</p>
            </div>
            <!-- Status Badge -->
            <span id="statusBadge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $status['success'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                <span class="w-2 h-2 rounded-full {{ $status['success'] ? 'bg-emerald-500' : 'bg-rose-500' }} mr-2"></span>
                <span id="statusText">{{ $status['success'] ? 'Connected to MikroTik' : 'Connection Failed' }}</span>
            </span>
        </div>

        <form action="{{ route('mikrotik.update') }}" method="POST" class="space-y-4" id="mikrotikForm">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">IP Address MikroTik *</label>
                    <input type="text" id="mikrotik_ip" name="mikrotik_ip" value="{{ old('mikrotik_ip', $credentials['ip']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono" placeholder="192.168.10.1">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Port API *</label>
                    <input type="number" id="mikrotik_port" name="mikrotik_port" value="{{ old('mikrotik_port', $credentials['port']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono" placeholder="8728">
                    <span class="text-[10px] text-slate-400">Default: 8728 (Plain API) / 8729 (API SSL)</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Username API *</label>
                    <input type="text" id="mikrotik_user" name="mikrotik_user" value="{{ old('mikrotik_user', $credentials['username']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono" placeholder="api_absensi">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Password API</label>
                    <input type="password" id="mikrotik_password" name="mikrotik_password" value="" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500" placeholder="•••••••• (Kosongkan jika tidak diubah)">
                </div>
            </div>

            <div class="flex items-center space-x-2 pt-2">
                <input type="checkbox" id="mikrotik_ssl" name="mikrotik_ssl" value="1" {{ $credentials['ssl'] ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded border-slate-300">
                <label for="mikrotik_ssl" class="text-xs font-semibold text-slate-700 cursor-pointer">Gunakan API SSL (Port 8729)</label>
            </div>

            <!-- Response Alert Box -->
            <div id="testResultBox" class="hidden p-4 rounded-xl text-xs font-medium border"></div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <button type="button" onclick="testMikrotikConnection()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold rounded-xl transition flex items-center shadow-sm">
                    <i class="fa-solid fa-plug mr-1.5" id="testIcon"></i> [ TEST CONNECTION ]
                </button>

                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md shadow-indigo-600/30 transition">
                    Simpan Konfigurasi
                </button>
            </div>
        </form>
    </div>

    <!-- Panduan & Instruksi RouterOS -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="font-bold text-slate-900 text-base flex items-center">
            <i class="fa-solid fa-circle-info text-indigo-500 mr-2"></i> Panduan Setup MikroTik
        </h3>
        <p class="text-xs text-slate-600 leading-relaxed">
            Untuk mengaktifkan integrasi absensi, buat user grup dan API user pada RouterOS MikroTik dengan hak akses minimum <code class="bg-slate-100 px-1 py-0.5 rounded font-mono">read</code> dan <code class="bg-slate-100 px-1 py-0.5 rounded font-mono">api</code>.
        </p>

        <div class="bg-slate-900 text-slate-200 p-3 rounded-xl text-[11px] font-mono overflow-x-auto space-y-1">
            <p class="text-emerald-400"># 1. Aktifkan Service API</p>
            <p>/ip service enable api</p>
            <br>
            <p class="text-emerald-400"># 2. Buat Group API Absensi</p>
            <p>/user group add name=api_group policy=read,api</p>
            <br>
            <p class="text-emerald-400"># 3. Buat User API Baru</p>
            <p>/user add name=api_absensi group=api_group password=password_api_123</p>
        </div>
    </div>
</div>

<!-- Log Riwayat Koneksi & Sinkronisasi -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mt-6">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Log Eksekusi & Sinkronisasi MikroTik</h3>
        <p class="text-xs text-slate-500">Catatan aktivitas komunikasi API dan scheduler</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3 px-6">Waktu Sync</th>
                    <th class="py-3 px-4">Tipe</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-6">Pesan Log</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-6 font-mono text-slate-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3 px-4 font-semibold text-slate-700 uppercase">{{ $log->type }}</td>
                        <td class="py-3 px-4">
                            @if($log->status === 'success')
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">SUCCESS</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">ERROR</span>
                            @endif
                        </td>
                        <td class="py-3 px-6 font-mono text-xs text-slate-700">{{ $log->message }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-400 text-xs">Belum ada riwayat log.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function testMikrotikConnection() {
        const icon = document.getElementById('testIcon');
        const box = document.getElementById('testResultBox');
        const statusBadge = document.getElementById('statusBadge');
        const statusText = document.getElementById('statusText');

        icon.classList.add('fa-spin');
        box.classList.add('hidden');

        const payload = {
            ip: document.getElementById('mikrotik_ip').value,
            port: document.getElementById('mikrotik_port').value,
            username: document.getElementById('mikrotik_user').value,
            password: document.getElementById('mikrotik_password').value,
            ssl: document.getElementById('mikrotik_ssl').checked ? 1 : 0
        };

        fetch('{{ route("mikrotik.test") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            icon.classList.remove('fa-spin');
            box.classList.remove('hidden');

            if (data.success) {
                box.className = "p-4 rounded-xl text-xs font-medium border bg-emerald-50 border-emerald-200 text-emerald-800";
                box.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-500 mr-2 text-sm"></i> <strong>Connected to MikroTik</strong> (${data.identity || 'RouterOS'})`;
                
                statusBadge.className = "inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800";
                statusText.innerText = "Connected to MikroTik";
            } else {
                box.className = "p-4 rounded-xl text-xs font-medium border bg-rose-50 border-rose-200 text-rose-800";
                box.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2 text-sm"></i> <strong>Connection Failed</strong>: ${data.message}`;

                statusBadge.className = "inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800";
                statusText.innerText = "Connection Failed";
            }
        })
        .catch(err => {
            icon.classList.remove('fa-spin');
            box.classList.remove('hidden');
            box.className = "p-4 rounded-xl text-xs font-medium border bg-rose-50 border-rose-200 text-rose-800";
            box.innerHTML = `<i class="fa-solid fa-circle-xmark text-rose-500 mr-2"></i> Connection Failed: Gagal menghubungi server web.`;
        });
    }
</script>
@endpush
