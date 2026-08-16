<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'company_name'         => Setting::get('company_name', 'PT. Solusi Teknologi Nusantara'),
            'company_address'      => Setting::get('company_address', 'Jl. Merdeka No. 100, Jakarta'),
            'company_logo'         => Setting::get('company_logo', ''),
            'jam_masuk'            => Setting::get('jam_masuk', '08:00'),
            'jam_pulang'           => Setting::get('jam_pulang', '17:00'),
            'batas_keterlambatan'  => Setting::get('batas_keterlambatan', '08:00'),
            'sync_interval'        => Setting::get('sync_interval', '1'),
            'timezone'             => Setting::get('timezone', 'Asia/Jakarta'),
            'cpu_threshold'        => Setting::get('cpu_threshold', '80'),
            'ram_threshold'        => Setting::get('ram_threshold', '85'),
            'ping_interval'        => Setting::get('ping_interval', '1'),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name'        => ['required', 'string', 'max:255'],
            'company_address'     => ['nullable', 'string', 'max:500'],
            'jam_masuk'           => ['required', 'string'],
            'jam_pulang'          => ['required', 'string'],
            'batas_keterlambatan' => ['required', 'string'],
            'sync_interval'       => ['required', 'numeric', 'min:1'],
            'timezone'            => ['required', 'string'],
            'cpu_threshold'       => ['required', 'numeric', 'min:1', 'max:100'],
            'ram_threshold'       => ['required', 'numeric', 'min:1', 'max:100'],
            'ping_interval'       => ['required', 'numeric', 'min:1'],
            'company_logo'        => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        Setting::set('company_name', $validated['company_name']);
        Setting::set('company_address', $validated['company_address']);
        Setting::set('jam_masuk', $validated['jam_masuk']);
        Setting::set('jam_pulang', $validated['jam_pulang']);
        Setting::set('batas_keterlambatan', $validated['batas_keterlambatan']);
        Setting::set('sync_interval', $validated['sync_interval']);
        Setting::set('timezone', $validated['timezone']);
        Setting::set('cpu_threshold', $validated['cpu_threshold']);
        Setting::set('ram_threshold', $validated['ram_threshold']);
        Setting::set('ping_interval', $validated['ping_interval']);

        if ($request->hasFile('company_logo')) {
            $path = $request->file('company_logo')->store('settings', 'public');
            Setting::set('company_logo', $path);
        }

        return redirect()->route('settings.index')->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}

