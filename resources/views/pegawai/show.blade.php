@extends('layouts.app')

@section('title', 'Detail Pegawai - CyberITNet System')
@section('title_header', 'Detail Profile Pegawai')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('pegawai.index') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar
        </a>
        <a href="{{ route('pegawai.edit', $pegawai->id) }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white font-semibold text-xs rounded-xl shadow-md transition">
            <i class="fa-solid fa-pen-to-square mr-1"></i> Edit Data
        </a>
    </div>

    <!-- Profile Header Card -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row items-center md:items-start space-y-4 md:space-y-0 md:space-x-6">
        <img src="{{ $pegawai->foto_url }}" class="w-24 h-24 rounded-2xl object-cover border-2 border-indigo-500 shadow-md" alt="Foto Profile">
        <div class="flex-1 text-center md:text-left space-y-1">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900">{{ $pegawai->nama }}</h2>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $pegawai->status ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                    {{ $pegawai->status ? 'Status: Aktif' : 'Status: Nonaktif' }}
                </span>
            </div>
            <p class="text-xs text-slate-500 font-mono">NIP / NIK: {{ $pegawai->nip ?? '-' }}</p>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t border-slate-100 text-xs">
                <div>
                    <span class="text-slate-400 block">Username Hotspot</span>
                    <span class="font-mono font-bold text-indigo-600">{{ $pegawai->username_hotspot }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">MAC Address</span>
                    <span class="font-mono text-slate-700">{{ $pegawai->mac_address ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Divisi</span>
                    <span class="font-semibold text-slate-800">{{ $pegawai->divisi ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Jabatan</span>
                    <span class="font-semibold text-slate-800">{{ $pegawai->jabatan ?? '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Absensi 30 Hari Terakhir -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h3 class="font-bold text-slate-900 text-base">Riwayat Kehadiran (30 Hari Terakhir)</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                        <th class="py-3 px-6">Tanggal</th>
                        <th class="py-3 px-4">Jam Masuk</th>
                        <th class="py-3 px-4">Jam Pulang</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Durasi</th>
                        <th class="py-3 px-4">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawai->absensis as $abs)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3 px-6 font-semibold text-slate-900">{{ $abs->tanggal->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 font-mono font-semibold text-slate-800">{{ $abs->jam_masuk ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-600">{{ $abs->jam_pulang ?? '-' }}</td>
                            <td class="py-3 px-4">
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
                            <td class="py-3 px-4 text-slate-600">{{ $abs->formatted_durasi }}</td>
                            <td class="py-3 px-4 text-slate-500">{{ $abs->keterangan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada riwayat absensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
