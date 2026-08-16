@extends('layouts.app')

@section('title', 'Laporan Kehadiran - CyberITNet System')
@section('title_header', 'Laporan & Rekapitulasi Kehadiran')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Laporan Kehadiran Karyawan</h2>
        <p class="text-xs text-slate-500">Filter berdasarkan periode waktu, divisi, dan nama pegawai</p>
    </div>
    <div class="flex items-center space-x-2">
        <a href="{{ route('laporan.export.excel', request()->all()) }}" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-emerald-600/30 transition flex items-center">
            <i class="fa-solid fa-file-excel mr-1.5"></i> Export Excel (CSV)
        </a>
        <a href="{{ route('laporan.export.pdf', request()->all()) }}" target="_blank" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-rose-600/30 transition flex items-center">
            <i class="fa-solid fa-file-pdf mr-1.5"></i> Export PDF
        </a>
    </div>
</div>

<!-- Filter Box -->
<div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
    <form action="{{ route('laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Periode</label>
            <select name="periode" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="hari" {{ $period === 'hari' ? 'selected' : '' }}>Hari Ini</option>
                <option value="minggu" {{ $period === 'minggu' ? 'selected' : '' }}>Minggu Ini</option>
                <option value="bulan" {{ $period === 'bulan' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="tahun" {{ $period === 'tahun' ? 'selected' : '' }}>Tahun Ini</option>
                <option value="kustom" {{ $period === 'kustom' ? 'selected' : '' }}>Kustom Tanggal</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Tanggal Selesai</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Filter Divisi</label>
            <select name="divisi" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                <option value="">-- Semua Divisi --</option>
                @foreach($divisis as $div)
                    <option value="{{ $div }}" {{ request('divisi') == $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end">
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition">
                <i class="fa-solid fa-filter mr-1"></i> Tampilkan Laporan
            </button>
        </div>
    </form>
</div>

<!-- Summary Metrics Bar -->
<div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
    <div class="bg-white p-4 rounded-xl border border-slate-200 text-center">
        <span class="text-xs text-slate-500 block">Total Record</span>
        <span class="text-xl font-extrabold text-slate-900">{{ number_format($totalRecord) }}</span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 text-center">
        <span class="text-xs text-slate-500 block">Total Hadir</span>
        <span class="text-xl font-extrabold text-emerald-600">{{ number_format($totalHadir) }}</span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 text-center">
        <span class="text-xs text-slate-500 block">Total Terlambat</span>
        <span class="text-xl font-extrabold text-amber-600">{{ number_format($totalTerlambat) }}</span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 text-center">
        <span class="text-xs text-slate-500 block">Total Izin</span>
        <span class="text-xl font-extrabold text-blue-600">{{ number_format($totalIzin) }}</span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 text-center">
        <span class="text-xs text-slate-500 block">Total Sakit</span>
        <span class="text-xl font-extrabold text-purple-600">{{ number_format($totalSakit) }}</span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 text-center">
        <span class="text-xs text-slate-500 block">Total Alpha</span>
        <span class="text-xl font-extrabold text-rose-600">{{ number_format($totalAlpha) }}</span>
    </div>
</div>

<!-- Tabel Rekapitulasi Per Pegawai -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100">
        <h3 class="font-bold text-slate-900 text-base">Rekapitulasi Kehadiran Per Pegawai</h3>
        <p class="text-xs text-slate-500">Periode: {{ date('d/m/Y', strtotime($startDate)) }} s/d {{ date('d/m/Y', strtotime($endDate)) }}</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3.5 px-6">Nama Pegawai</th>
                    <th class="py-3.5 px-4">Divisi</th>
                    <th class="py-3.5 px-4 text-center">Hadir</th>
                    <th class="py-3.5 px-4 text-center">Terlambat</th>
                    <th class="py-3.5 px-4 text-center">Izin</th>
                    <th class="py-3.5 px-4 text-center">Sakit</th>
                    <th class="py-3.5 px-4 text-center">Alpha</th>
                    <th class="py-3.5 px-6 text-center">Total Absen</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($pegawaiSummary as $sum)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3.5 px-6 flex items-center space-x-3">
                            <img src="{{ $sum['pegawai']->foto_url }}" class="w-8 h-8 rounded-full object-cover border border-slate-200" alt="Avatar">
                            <div>
                                <p class="font-bold text-slate-900 text-sm">{{ $sum['pegawai']->nama }}</p>
                                <p class="text-slate-400 text-[11px]">NIP: {{ $sum['pegawai']->nip ?? '-' }}</p>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-700 font-medium">{{ $sum['pegawai']->divisi ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-center font-bold text-emerald-600">{{ $sum['hadir'] }}</td>
                        <td class="py-3.5 px-4 text-center font-bold text-amber-600">{{ $sum['terlambat'] }}</td>
                        <td class="py-3.5 px-4 text-center font-bold text-blue-600">{{ $sum['izin'] }}</td>
                        <td class="py-3.5 px-4 text-center font-bold text-purple-600">{{ $sum['sakit'] }}</td>
                        <td class="py-3.5 px-4 text-center font-bold text-rose-600">{{ $sum['alpha'] }}</td>
                        <td class="py-3.5 px-6 text-center font-bold text-slate-900">{{ $sum['total'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                            Tidak ada data rekapitulasi untuk periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
