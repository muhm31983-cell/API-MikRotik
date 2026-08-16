@extends('layouts.app')

@section('title', 'Incident Management - NOC System')
@section('title_header', 'Manajemen Tiket Insiden (Incident Tickets)')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Daftar Tiket Gangguan Jaringan</h2>
        <p class="text-xs text-slate-400">Tracking siklus tiket insiden dari deteksi hingga resolusi</p>
    </div>
    <button onclick="document.getElementById('createIncidentModal').classList.remove('hidden')" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
        <i class="fa-solid fa-plus mr-1.5"></i> Buat Tiket Insiden Manual
    </button>
</div>

<!-- Table Incidents -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Kode Tiket</th>
                    <th class="py-3.5 px-4">Perangkat Router</th>
                    <th class="py-3.5 px-6">Judul Insiden</th>
                    <th class="py-3.5 px-4">Severity</th>
                    <th class="py-3.5 px-4">Status Tiket</th>
                    <th class="py-3.5 px-4">Waktu Deteksi</th>
                    <th class="py-3.5 px-6 text-center">Aksi / Status Update</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($incidents as $inc)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-mono font-bold text-cyan-400">{{ $inc->incident_code }}</td>
                        <td class="py-3.5 px-4 font-bold text-white">{{ $inc->device->name ?? '-' }}</td>
                        <td class="py-3.5 px-6 font-semibold text-slate-200">
                            {{ $inc->title }}
                            @if($inc->root_cause)
                                <span class="block text-[10px] text-slate-500 font-normal">Akar Masalah: {{ $inc->root_cause }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-bold text-rose-400">{{ $inc->severity }}</td>
                        <td class="py-3.5 px-4 font-bold">
                            @if($inc->status === 'OPEN')
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-400 border border-rose-500/30">OPEN</span>
                            @elseif($inc->status === 'INVESTIGATING')
                                <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-400 border border-amber-500/30">INVESTIGATING</span>
                            @elseif($inc->status === 'RESOLVED')
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">RESOLVED</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-slate-500/20 text-slate-400 border border-slate-500/30">CLOSED</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-400">{{ $inc->detected_at->format('d/m/Y H:i') }}</td>
                        <td class="py-3.5 px-6 text-center">
                            <form action="{{ route('incidents.update-status', $inc->id) }}" method="POST" class="inline flex items-center space-x-1 justify-center">
                                @csrf
                                <select name="status" onchange="this.form.submit()" class="px-2 py-1 bg-slate-950 border border-slate-800 text-[10px] font-bold text-slate-300 rounded focus:outline-none">
                                    <option value="OPEN" {{ $inc->status === 'OPEN' ? 'selected' : '' }}>OPEN</option>
                                    <option value="INVESTIGATING" {{ $inc->status === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                                    <option value="RESOLVED" {{ $inc->status === 'RESOLVED' ? 'selected' : '' }}>RESOLVED</option>
                                    <option value="CLOSED" {{ $inc->status === 'CLOSED' ? 'selected' : '' }}>CLOSED</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-500 text-xs">Belum ada tiket insiden.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Buat Tiket Insiden -->
<div id="createIncidentModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-white text-sm">Buat Tiket Insiden Manual</h3>
            <button onclick="document.getElementById('createIncidentModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('incidents.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Pilih Perangkat Router *</label>
                <select name="device_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white">
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->ip }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Judul Insiden *</label>
                <input type="text" name="title" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white" placeholder="Koneksi WAN Terputus / High CPU">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Tingkat Keparahan (Severity) *</label>
                <select name="severity" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white">
                    <option value="LOW">LOW</option>
                    <option value="MEDIUM">MEDIUM</option>
                    <option value="HIGH">HIGH</option>
                    <option value="CRITICAL">CRITICAL</option>
                </select>
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Deskripsi Masalah *</label>
                <textarea name="description" rows="3" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white" placeholder="Rincian kendala jaringan..."></textarea>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('createIncidentModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-bold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-cyan-600 text-white rounded-xl font-bold shadow-md">Buat Tiket</button>
            </div>
        </form>
    </div>
</div>
@endsection
