@extends('layouts.app')

@section('title', 'Edit Perangkat - NOC System')
@section('title_header', 'Edit Perangkat MikroTik')

@section('content')
<div class="max-w-2xl mx-auto bg-slate-900/90 p-8 rounded-2xl border border-slate-800 shadow-2xl space-y-6">
    <div class="flex items-center justify-between border-b border-slate-800 pb-4">
        <div>
            <h2 class="text-base font-bold text-white">Edit Router: {{ $device->name }}</h2>
            <p class="text-xs text-slate-400">Perbarui kredensial koneksi atau port API RouterOS</p>
        </div>
        <a href="{{ route('devices.index') }}" class="px-3 py-1.5 bg-slate-800 text-slate-300 font-bold text-xs rounded-xl hover:bg-slate-700 transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>

    <form action="{{ route('devices.update', $device->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Nama Perangkat *</label>
                <input type="text" name="name" value="{{ old('name', $device->name) }}" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">IP Address Router *</label>
                <input type="text" name="ip" value="{{ old('ip', $device->ip) }}" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Port API *</label>
                <input type="number" name="port" value="{{ old('port', $device->port) }}" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Username API *</label>
                <input type="text" name="username" value="{{ old('username', $device->username) }}" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Password API (Ganti)</label>
                <input type="password" name="password" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500" placeholder="•••••••• (Kosongkan jika tidak diubah)">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Lokasi Perangkat</label>
                <input type="text" name="location" value="{{ old('location', $device->location) }}" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        <div class="flex items-center space-x-2 pt-2">
            <input type="checkbox" id="api_ssl" name="api_ssl" value="1" {{ $device->api_ssl ? 'checked' : '' }} class="w-4 h-4 text-cyan-600 rounded border-slate-800">
            <label for="api_ssl" class="text-xs text-slate-300 cursor-pointer">Gunakan API SSL (Port 8729)</label>
        </div>

        <div class="pt-4 border-t border-slate-800 flex justify-end space-x-2">
            <a href="{{ route('devices.index') }}" class="px-4 py-2 bg-slate-800 text-slate-300 text-xs font-semibold rounded-xl">Batal</a>
            <button type="submit" class="px-5 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-xl shadow-md">Perbarui Perangkat</button>
        </div>
    </form>
</div>
@endsection
