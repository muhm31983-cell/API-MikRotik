@extends('layouts.app')

@section('title', 'Alert Rules - NOC System')
@section('title_header', 'Pengaturan Ambang Batas (Alert Rules)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Rules Table -->
    <div class="lg:col-span-2 bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-6 border-b border-slate-800">
            <h3 class="font-extrabold text-white text-sm">Daftar Rule Ambang Batas Aktif</h3>
            <p class="text-xs text-slate-400">Aturan yang secara otomatis dievaluasi oleh Alert Engine</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <th class="py-3 px-6">Nama Rule</th>
                        <th class="py-3 px-4">Tipe Metrik</th>
                        <th class="py-3 px-4">Kondisi Threshold</th>
                        <th class="py-3 px-4">Severity</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($rules as $r)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-6 font-bold text-white">{{ $r->name }}</td>
                            <td class="py-3.5 px-4 font-mono text-cyan-400 uppercase">{{ $r->metric_type }}</td>
                            <td class="py-3.5 px-4 font-mono text-amber-400 font-bold">{{ $r->operator }} {{ $r->threshold_value }}</td>
                            <td class="py-3.5 px-4 font-bold text-rose-400">{{ $r->severity }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">AKTIF</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Tambah Rule -->
    <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
        <h3 class="font-extrabold text-white text-sm">Tambah Alert Rule Baru</h3>
        <form action="{{ route('alert-rules.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Nama Rule *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500" placeholder="High Packet Loss > 20%">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Tipe Metrik *</label>
                <select name="metric_type" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none">
                    <option value="cpu">CPU Usage (%)</option>
                    <option value="memory">Memory Usage (%)</option>
                    <option value="disk">Disk Storage Usage (%)</option>
                    <option value="packet_loss">Packet Loss (%)</option>
                    <option value="interface_down">Interface Link DOWN</option>
                    <option value="device_offline">Router Device Offline</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Operator *</label>
                    <select name="operator" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none font-mono">
                        <option value=">">&gt; (Lebih dari)</option>
                        <option value=">=">&gt;= (Lebih dari atau sama)</option>
                        <option value="<">&lt; (Kurang dari)</option>
                        <option value="==">== (Sama dengan)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Nilai Threshold *</label>
                    <input type="number" step="0.1" name="threshold_value" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none font-mono" placeholder="80">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Tingkat Keparahan (Severity) *</label>
                <select name="severity" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none">
                    <option value="LOW">LOW</option>
                    <option value="MEDIUM">MEDIUM</option>
                    <option value="HIGH">HIGH</option>
                    <option value="CRITICAL">CRITICAL</option>
                </select>
            </div>

            <button type="submit" class="w-full py-2.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                Simpan Alert Rule
            </button>
        </form>
    </div>
</div>
@endsection
