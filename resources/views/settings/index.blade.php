@extends('layouts.app')

@section('title', 'Pengaturan - CyberITNet System')
@section('title_header', 'Pengaturan Sistem & Konfigurasi NOC')

@section('content')
<div class="max-w-4xl mx-auto bg-slate-900 p-8 rounded-2xl border border-slate-800 shadow-xl space-y-6 text-slate-200">
    <div class="border-b border-slate-800 pb-4">
        <h2 class="text-lg font-extrabold text-white flex items-center">
            <i class="fa-solid fa-gears text-cyan-400 mr-2.5"></i> CyberITNet System Settings
        </h2>
        <p class="text-xs text-slate-400">Atur parameter jaringan, threshold alert, interval monitoring, dan profil organisasi NOC</p>
    </div>

    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        
        <!-- Section 1: Profil Organisasi / NOC -->
        <div>
            <h3 class="font-bold text-cyan-400 text-xs uppercase tracking-widest mb-3 flex items-center">
                <i class="fa-solid fa-building mr-2"></i> Profil Organisasi NOC & Sistem
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Nama Organisasi / Perusahaan *</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? 'CyberITNet Enterprise') }}" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Logo Organisasi</label>
                    <input type="file" name="company_logo" accept="image/*" class="block w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-cyan-500/20 file:text-cyan-300 hover:file:bg-cyan-500/30">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Alamat Headquarter NOC</label>
                    <textarea name="company_address" rows="2" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400">{{ old('company_address', $settings['company_address'] ?? 'Datacenter HQ - CyberITNet Infrastructure') }}</textarea>
                </div>
            </div>
        </div>

        <hr class="border-slate-800">

        <!-- Section 2: Monitoring & Health Check Parameters -->
        <div>
            <h3 class="font-bold text-cyan-400 text-xs uppercase tracking-widest mb-3 flex items-center">
                <i class="fa-solid fa-gauge-high mr-2"></i> Health Check & Threshold Monitoring
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">CPU Load Warning (%) *</label>
                    <input type="number" name="cpu_threshold" value="{{ old('cpu_threshold', $settings['cpu_threshold'] ?? 80) }}" min="1" max="100" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono font-semibold">
                    <span class="text-[10px] text-slate-500">Pemicu alert jika CPU router > threshold</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">RAM Usage Warning (%) *</label>
                    <input type="number" name="ram_threshold" value="{{ old('ram_threshold', $settings['ram_threshold'] ?? 85) }}" min="1" max="100" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono font-semibold">
                    <span class="text-[10px] text-slate-500">Pemicu alert jika Memory > threshold</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Interval Ping Latency (Menit) *</label>
                    <input type="number" name="ping_interval" value="{{ old('ping_interval', $settings['ping_interval'] ?? 1) }}" min="1" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono font-semibold">
                    <span class="text-[10px] text-slate-500">Siklus pengujian SLA koneksi internet</span>
                </div>
            </div>
        </div>

        <hr class="border-slate-800">

        <!-- Section 3: System & Timezone -->
        <div>
            <h3 class="font-bold text-cyan-400 text-xs uppercase tracking-widest mb-3 flex items-center">
                <i class="fa-solid fa-globe mr-2"></i> Parameter Sistem & Timezone
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Interval Polling Devices (Menit) *</label>
                    <input type="number" name="sync_interval" value="{{ old('sync_interval', $settings['sync_interval'] ?? 1) }}" min="1" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono">
                    <span class="text-[10px] text-slate-500">Frekuensi scheduler membaca status RouterOS (1 = Setiap 1 Menit)</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Zona Waktu Server (Timezone) *</label>
                    <select name="timezone" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400">
                        <option value="Asia/Jakarta" {{ ($settings['timezone'] ?? 'Asia/Jakarta') === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" {{ ($settings['timezone'] ?? '') === 'Asia/Makassar' ? 'selected' : '' }}>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" {{ ($settings['timezone'] ?? '') === 'Asia/Jayapura' ? 'selected' : '' }}>Asia/Jayapura (WIT)</option>
                    </select>
                </div>
            </div>

            <!-- Subsection 3.2: Hotspot Attendance Sync -->
            <div class="mt-6 border-t border-slate-800/60 pt-4">
                <h4 class="font-bold text-slate-300 text-[11px] uppercase tracking-wider mb-3">
                    <i class="fa-solid fa-clock-rotate-left text-cyan-400 mr-1.5"></i> Parameter Kehadiran Hotspot
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Jam Masuk (Format 24 Jam)</label>
                        <input type="text" name="jam_masuk" value="{{ old('jam_masuk', $settings['jam_masuk'] ?? '08:00') }}" placeholder="08:00" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Jam Pulang (Format 24 Jam)</label>
                        <input type="text" name="jam_pulang" value="{{ old('jam_pulang', $settings['jam_pulang'] ?? '17:00') }}" placeholder="17:00" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Batas Keterlambatan</label>
                        <input type="text" name="batas_keterlambatan" value="{{ old('batas_keterlambatan', $settings['batas_keterlambatan'] ?? '08:00') }}" placeholder="08:00" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-400 font-mono font-semibold">
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-800 flex justify-end">
            <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-cyan-600 to-blue-600 hover:from-cyan-500 hover:to-blue-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-cyan-600/30 transition">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Konfigurasi CyberITNet
            </button>
        </div>
    </form>
</div>
@endsection
