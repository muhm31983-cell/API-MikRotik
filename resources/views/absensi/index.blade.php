@extends('layouts.app')

@section('title', 'Data Kehadiran - CyberITNet System')
@section('title_header', 'Data Log Kehadiran')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Rekap Data Absensi</h2>
        <p class="text-xs text-slate-500">Catatan kehadiran terdeteksi otomatis & manual</p>
    </div>
    <div class="flex items-center space-x-2">
        <a href="{{ route('absensi.export.excel', request()->all()) }}" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-emerald-600/30 transition flex items-center">
            <i class="fa-solid fa-file-excel mr-1.5"></i> Export Excel
        </a>
        <a href="{{ route('absensi.export.pdf', request()->all()) }}" target="_blank" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-rose-600/30 transition flex items-center">
            <i class="fa-solid fa-file-pdf mr-1.5"></i> Export PDF
        </a>
        <button onclick="document.getElementById('manualModal').classList.remove('hidden')" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-indigo-600/30 transition flex items-center">
            <i class="fa-solid fa-plus mr-1.5"></i> Input Manual
        </button>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
    <form action="{{ route('absensi.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
        <div>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Nama / NIP..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
        </div>
        <div>
            <input type="date" name="tanggal" value="{{ request('tanggal', request('all_date') ? '' : date('Y-m-d')) }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
        </div>
        <div>
            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="">-- Semua Status --</option>
                <option value="HADIR" {{ request('status') === 'HADIR' ? 'selected' : '' }}>HADIR</option>
                <option value="TERLAMBAT" {{ request('status') === 'TERLAMBAT' ? 'selected' : '' }}>TERLAMBAT</option>
                <option value="IZIN" {{ request('status') === 'IZIN' ? 'selected' : '' }}>IZIN</option>
                <option value="SAKIT" {{ request('status') === 'SAKIT' ? 'selected' : '' }}>SAKIT</option>
                <option value="ALPHA" {{ request('status') === 'ALPHA' ? 'selected' : '' }}>ALPHA</option>
            </select>
        </div>
        <div>
            <select name="pegawai_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="">-- Semua Pegawai --</option>
                @foreach($pegawais as $p)
                    <option value="{{ $p->id }}" {{ request('pegawai_id') == $p->id ? 'selected' : '' }}>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center space-x-2">
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition">
                <i class="fa-solid fa-filter mr-1"></i> Filter
            </button>
            <a href="{{ route('absensi.index', ['all_date' => 1]) }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition">
                Semua
            </a>
        </div>
    </form>
</div>

<!-- Table Data Absensi -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3.5 px-4 w-12 text-center">No</th>
                    <th class="py-3.5 px-6">Pegawai</th>
                    <th class="py-3.5 px-4">Tanggal</th>
                    <th class="py-3.5 px-4">Jam Masuk</th>
                    <th class="py-3.5 px-4">Jam Pulang</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4">Durasi</th>
                    <th class="py-3.5 px-4">Keterangan</th>
                    <th class="py-3.5 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($absensis as $index => $abs)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3.5 px-4 text-center text-slate-400 font-mono">
                            {{ $absensis->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-6 flex items-center space-x-3">
                            <img src="{{ $abs->pegawai->foto_url ?? '' }}" class="w-8 h-8 rounded-full object-cover border border-slate-200" alt="Avatar">
                            <div>
                                <p class="font-bold text-slate-900 text-sm">{{ $abs->pegawai->nama ?? 'Pegawai Terhapus' }}</p>
                                <p class="text-slate-400 text-[11px]">NIP: {{ $abs->pegawai->nip ?? '-' }}</p>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">
                            {{ $abs->tanggal->format('d/m/Y') }}
                        </td>
                        <td class="py-3.5 px-4 font-mono font-semibold text-slate-800">
                            {{ $abs->jam_masuk ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-600">
                            {{ $abs->jam_pulang ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4">
                            @if($abs->status === 'HADIR')
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold text-[10px]">HADIR</span>
                            @elseif($abs->status === 'TERLAMBAT')
                                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold text-[10px]">TERLAMBAT</span>
                            @elseif($abs->status === 'IZIN')
                                <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 font-semibold text-[10px]">IZIN</span>
                            @elseif($abs->status === 'SAKIT')
                                <span class="px-2.5 py-1 rounded-full bg-purple-100 text-purple-800 font-semibold text-[10px]">SAKIT</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-semibold text-[10px]">ALPHA</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 font-mono">
                            {{ $abs->formatted_durasi }}
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                            {{ $abs->keterangan ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <form action="{{ route('absensi.destroy', $abs->id) }}" method="POST" onsubmit="return confirm('Hapus record absensi ini?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-slate-100 transition">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-slate-400 text-xs">
                            <i class="fa-solid fa-calendar-xmark text-3xl mb-2 text-slate-300"></i>
                            <p>Data absensi tidak ditemukan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($absensis->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $absensis->links() }}
        </div>
    @endif
</div>

<!-- Modal Input Absensi Manual -->
<div id="manualModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Input Absensi Manual</h3>
            <button onclick="document.getElementById('manualModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('absensi.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Pilih Pegawai *</label>
                <select name="pegawai_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    <option value="">-- Pilih Pegawai --</option>
                    @foreach($pegawais as $peg)
                        <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->username_hotspot }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Tanggal *</label>
                <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Jam Masuk</label>
                    <input type="time" name="jam_masuk" value="08:00" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Jam Pulang</label>
                    <input type="time" name="jam_pulang" value="17:00" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Status Kehadiran *</label>
                <select name="status" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    <option value="HADIR">HADIR</option>
                    <option value="TERLAMBAT">TERLAMBAT</option>
                    <option value="IZIN">IZIN</option>
                    <option value="SAKIT">SAKIT</option>
                    <option value="ALPHA">ALPHA</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Keterangan / Catatan</label>
                <textarea name="keterangan" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500" placeholder="Alasan izin / surat dokter..."></textarea>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('manualModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 font-semibold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white font-semibold text-xs rounded-xl hover:bg-indigo-700 shadow-md">Simpan Record</button>
            </div>
        </form>
    </div>
</div>
@endsection
