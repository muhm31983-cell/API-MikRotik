@extends('layouts.app')

@section('title', 'Backup & Restore - NOC System')
@section('title_header', 'Manajemen Backup & Restore Konfigurasi Router')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Daftar Backup Konfigurasi RouterOS</h2>
        <p class="text-xs text-slate-400">Pencadangan berkala otomatis dan manual export (.rsc)</p>
    </div>
    <button onclick="document.getElementById('createBackupModal').classList.remove('hidden')" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
        <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i> Buat Backup Baru Now
    </button>
</div>

<!-- Table Backups -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Waktu Backup</th>
                    <th class="py-3.5 px-4">Perangkat Router</th>
                    <th class="py-3.5 px-4">Nama File</th>
                    <th class="py-3.5 px-4">Tipe Backup</th>
                    <th class="py-3.5 px-4">Ukuran File</th>
                    <th class="py-3.5 px-4">Dibuat Oleh</th>
                    <th class="py-3.5 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @forelse($backups as $bk)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-mono text-slate-400">{{ $bk->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3.5 px-4 font-bold text-white">{{ $bk->device->name ?? '-' }}</td>
                        <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">{{ $bk->filename }}</td>
                        <td class="py-3.5 px-4 font-mono text-slate-300 uppercase">{{ $bk->backup_type }}</td>
                        <td class="py-3.5 px-4 font-mono text-slate-400">{{ number_format($bk->file_size / 1024, 2) }} KB</td>
                        <td class="py-3.5 px-4 text-slate-400">{{ $bk->creator->name ?? 'System' }}</td>
                        <td class="py-3.5 px-6 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="{{ route('backups.download', $bk->id) }}" class="px-3 py-1 bg-cyan-600/20 text-cyan-300 hover:bg-cyan-600/30 border border-cyan-500/30 rounded font-bold text-[10px] transition">
                                    <i class="fa-solid fa-download mr-1"></i> Download
                                </a>
                                <form action="{{ route('backups.destroy', $bk->id) }}" method="POST" onsubmit="return confirm('Hapus file backup ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 text-slate-400 hover:text-rose-400 transition">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-500 text-xs">Belum ada file backup tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Create Backup -->
<div id="createBackupModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-white text-sm">Buat Backup Router Baru</h3>
            <button onclick="document.getElementById('createBackupModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('backups.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Pilih Target Router *</label>
                <select name="device_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white">
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->ip }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Tipe Backup *</label>
                <select name="backup_type" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-mono">
                    <option value="rsc_export">.rsc Export File (Script Konfigurasi Tekstual)</option>
                    <option value="binary_backup">.backup File (Binary System Backup)</option>
                </select>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('createBackupModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-bold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-cyan-600 text-white rounded-xl font-bold shadow-md">Proses Backup</button>
            </div>
        </form>
    </div>
</div>
@endsection
