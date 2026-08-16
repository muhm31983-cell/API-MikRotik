<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $query = Pegawai::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('username_hotspot', 'like', "%{$search}%")
                  ->orWhere('mac_address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('divisi')) {
            $query->where('divisi', $request->input('divisi'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status') === '1');
        }

        $pegawais = $query->orderBy('nama', 'asc')->paginate(15)->withQueryString();

        $divisis = Pegawai::whereNotNull('divisi')->select('divisi')->distinct()->pluck('divisi');

        return view('pegawai.index', compact('pegawais', 'divisis'));
    }

    public function create()
    {
        return view('pegawai.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nip'              => ['nullable', 'string', 'max:50', 'unique:pegawais,nip'],
            'nama'             => ['required', 'string', 'max:150'],
            'username_hotspot' => ['required', 'string', 'max:100', 'unique:pegawais,username_hotspot'],
            'mac_address'      => ['nullable', 'string', 'max:50'],
            'divisi'           => ['nullable', 'string', 'max:100'],
            'jabatan'          => ['nullable', 'string', 'max:100'],
            'status'           => ['required', 'boolean'],
            'foto'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'nama.required'             => 'Nama lengkap wajib diisi.',
            'username_hotspot.required' => 'Username Hotspot MikroTik wajib diisi.',
            'username_hotspot.unique'   => 'Username Hotspot sudah digunakan pegawai lain.',
            'nip.unique'                => 'NIP sudah digunakan.',
            'foto.image'                => 'File foto harus berupa gambar.',
            'foto.max'                  => 'Ukuran foto maksimal 2MB.',
        ]);

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('pegawai', 'public');
            $validated['foto'] = $path;
        }

        Pegawai::create($validated);

        return redirect()->route('pegawai.index')->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    public function show($id)
    {
        $pegawai = Pegawai::with(['absensis' => function ($q) {
            $q->orderBy('tanggal', 'desc')->take(30);
        }])->findOrFail($id);

        return view('pegawai.show', compact('pegawai'));
    }

    public function edit($id)
    {
        $pegawai = Pegawai::findOrFail($id);
        return view('pegawai.edit', compact('pegawai'));
    }

    public function update(Request $request, $id)
    {
        $pegawai = Pegawai::findOrFail($id);

        $validated = $request->validate([
            'nip'              => ['nullable', 'string', 'max:50', Rule::unique('pegawais', 'nip')->ignore($pegawai->id)],
            'nama'             => ['required', 'string', 'max:150'],
            'username_hotspot' => ['required', 'string', 'max:100', Rule::unique('pegawais', 'username_hotspot')->ignore($pegawai->id)],
            'mac_address'      => ['nullable', 'string', 'max:50'],
            'divisi'           => ['nullable', 'string', 'max:100'],
            'jabatan'          => ['nullable', 'string', 'max:100'],
            'status'           => ['required', 'boolean'],
            'foto'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'nama.required'             => 'Nama lengkap wajib diisi.',
            'username_hotspot.required' => 'Username Hotspot MikroTik wajib diisi.',
            'username_hotspot.unique'   => 'Username Hotspot sudah digunakan.',
            'nip.unique'                => 'NIP sudah terdaftar.',
        ]);

        if ($request->hasFile('foto')) {
            if ($pegawai->foto && Storage::disk('public')->exists($pegawai->foto)) {
                Storage::disk('public')->delete($pegawai->foto);
            }
            $validated['foto'] = $request->file('foto')->store('pegawai', 'public');
        }

        $pegawai->update($validated);

        return redirect()->route('pegawai.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $pegawai = Pegawai::findOrFail($id);

        if ($pegawai->foto && Storage::disk('public')->exists($pegawai->foto)) {
            Storage::disk('public')->delete($pegawai->foto);
        }

        $pegawai->delete();

        return redirect()->route('pegawai.index')->with('success', 'Pegawai berhasil dihapus.');
    }

    /**
     * Import Pegawai dari file CSV/Excel
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:2048'],
        ], [
            'file.required' => 'Pilih file CSV / Excel untuk diimport.',
            'file.mimes'    => 'Format file harus berupa CSV atau TXT.',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle, 1000, ',');

        $count = 0;
        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($data) >= 3) {
                $nip              = trim($data[0] ?? '');
                $nama             = trim($data[1] ?? '');
                $username_hotspot = trim($data[2] ?? '');
                $divisi           = trim($data[3] ?? '');
                $jabatan          = trim($data[4] ?? '');
                $mac_address      = trim($data[5] ?? '');

                if (!empty($nama) && !empty($username_hotspot)) {
                    Pegawai::updateOrCreate(
                        ['username_hotspot' => $username_hotspot],
                        [
                            'nip'         => $nip ?: null,
                            'nama'        => $nama,
                            'divisi'      => $divisi ?: null,
                            'jabatan'     => $jabatan ?: null,
                            'mac_address' => $mac_address ?: null,
                            'status'      => true,
                        ]
                    );
                    $count++;
                }
            }
        }
        fclose($handle);

        return redirect()->route('pegawai.index')->with('success', "Berhasil mengimport {$count} data pegawai.");
    }
}
