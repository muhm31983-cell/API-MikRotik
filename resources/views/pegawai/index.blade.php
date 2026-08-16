@extends('layouts.app')

@section('title', 'Manajemen Pegawai - CyberITNet System')
@section('title_header', 'Manajemen Pegawai')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Daftar Pegawai</h2>
        <p class="text-xs text-slate-500">Kelola data karyawan dan kredensial MikroTik Hotspot</p>
    </div>
    <div class="flex items-center space-x-2">
        <button onclick="document.getElementById('importModal').classList.remove('hidden')" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold text-xs rounded-xl transition flex items-center">
            <i class="fa-solid fa-file-import mr-1.5"></i> Import CSV
        </button>
        <a href="{{ route('pegawai.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-indigo-600/30 transition flex items-center">
            <i class="fa-solid fa-user-plus mr-1.5"></i> Tambah Pegawai
        </a>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
    <form action="{{ route('pegawai.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
        <div>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIP, Nama, Hotspot User..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
        </div>
        <div>
            <select name="divisi" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="">-- Semua Divisi --</option>
                @foreach($divisis as $div)
                    <option value="{{ $div }}" {{ request('divisi') == $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="">-- Semua Status --</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-center space-x-2">
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Filter
            </button>
            <a href="{{ route('pegawai.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Table Pegawai -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3.5 px-6">Pegawai</th>
                    <th class="py-3.5 px-4">Hotspot Username</th>
                    <th class="py-3.5 px-4">MAC Address</th>
                    <th class="py-3.5 px-4">Divisi / Jabatan</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($pegawais as $peg)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3.5 px-6 flex items-center space-x-3">
                            <img src="{{ $peg->foto_url }}" class="w-9 h-9 rounded-full object-cover border border-slate-200" alt="Avatar">
                            <div>
                                <p class="font-bold text-slate-900 text-sm">{{ $peg->nama }}</p>
                                <p class="text-slate-400 text-[11px]">NIP: {{ $peg->nip ?? '-' }}</p>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-semibold text-indigo-600">
                            <i class="fa-solid fa-wifi text-slate-400 mr-1 text-[10px]"></i> {{ $peg->username_hotspot }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-600">
                            {{ $peg->mac_address ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-slate-700">
                            <span class="font-medium">{{ $peg->divisi ?? '-' }}</span><br>
                            <span class="text-slate-400 text-[11px]">{{ $peg->jabatan ?? '-' }}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($peg->status)
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold text-[10px]">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 font-semibold text-[10px]">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-6 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="{{ route('pegawai.show', $peg->id) }}" class="p-1.5 text-slate-500 hover:text-indigo-600 rounded-lg hover:bg-slate-100 transition" title="Detail Profile">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="{{ route('pegawai.edit', $peg->id) }}" class="p-1.5 text-slate-500 hover:text-amber-600 rounded-lg hover:bg-slate-100 transition" title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <form action="{{ route('pegawai.destroy', $peg->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pegawai ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-slate-500 hover:text-rose-600 rounded-lg hover:bg-slate-100 transition" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                            <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300"></i>
                            <p>Data pegawai tidak ditemukan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pegawais->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $pegawais->links() }}
        </div>
    @endif
</div>

<!-- Modal Import CSV -->
<div id="importModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Import Data Pegawai (CSV)</h3>
            <button onclick="document.getElementById('importModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <p class="text-xs text-slate-500">
            Unggah file CSV dengan format kolom: <br>
            <code class="bg-slate-100 p-1 rounded font-mono">NIP, Nama, Username Hotspot, Divisi, Jabatan, MAC Address</code>
        </p>

        <form action="{{ route('pegawai.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <input type="file" name="file" accept=".csv,.txt" required class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('importModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 font-semibold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold text-xs rounded-xl hover:bg-indigo-700 shadow-md">Proses Import</button>
            </div>
        </form>
    </div>
</div>
@endsection
