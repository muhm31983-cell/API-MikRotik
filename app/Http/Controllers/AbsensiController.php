<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pegawai;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    public function index(Request $request)
    {
        $query = Absensi::with('pegawai');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('pegawai', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('username_hotspot', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tanggal')) {
            $query->where('tanggal', $request->input('tanggal'));
        } else {
            // Default tanggal hari ini jika tidak difilter
            if (!$request->has('all_date')) {
                $tz = Setting::get('timezone', 'Asia/Jakarta');
                $query->where('tanggal', Carbon::now($tz)->toDateString());
            }
        }

        if ($request->filled('pegawai_id')) {
            $query->where('pegawai_id', $request->input('pegawai_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $absensis = $query->orderBy('tanggal', 'desc')
            ->orderBy('jam_masuk', 'desc')
            ->paginate(20)
            ->withQueryString();

        $pegawais = Pegawai::where('status', true)->orderBy('nama', 'asc')->get();

        return view('absensi.index', compact('absensis', 'pegawais'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'tanggal'    => ['required', 'date'],
            'jam_masuk'  => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
            'status'     => ['required', 'in:HADIR,TERLAMBAT,IZIN,SAKIT,ALPHA'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        if (empty($validated['jam_masuk']) && in_array($validated['status'], ['HADIR', 'TERLAMBAT'])) {
            $validated['jam_masuk'] = Carbon::now()->format('H:i:s');
        }

        if (!empty($validated['jam_masuk']) && !empty($validated['jam_pulang'])) {
            $masuk = Carbon::parse($validated['tanggal'] . ' ' . $validated['jam_masuk']);
            $pulang = Carbon::parse($validated['tanggal'] . ' ' . $validated['jam_pulang']);
            $validated['durasi_menit'] = max(0, $masuk->diffInMinutes($pulang));
        }

        Absensi::updateOrCreate(
            [
                'pegawai_id' => $validated['pegawai_id'],
                'tanggal'    => $validated['tanggal'],
            ],
            $validated
        );

        return redirect()->route('absensi.index')->with('success', 'Data absensi manual berhasil disimpan.');
    }

    public function destroy($id)
    {
        $absensi = Absensi::findOrFail($id);
        $absensi->delete();

        return redirect()->route('absensi.index')->with('success', 'Data absensi berhasil dihapus.');
    }

    /**
     * Export Data Absensi ke CSV/Excel
     */
    public function exportExcel(Request $request)
    {
        $filename = 'data_absensi_' . date('Y-m-d_H-i-s') . '.csv';

        $query = Absensi::with('pegawai');
        if ($request->filled('tanggal')) {
            $query->where('tanggal', $request->input('tanggal'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('pegawai_id')) {
            $query->where('pegawai_id', $request->input('pegawai_id'));
        }

        $records = $query->orderBy('tanggal', 'desc')->get();

        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            // BOM UTF-8
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, ['No', 'NIP', 'Nama Pegawai', 'Divisi', 'Tanggal', 'Jam Masuk', 'Jam Pulang', 'Status', 'Durasi', 'IP Address', 'Keterangan']);

            $no = 1;
            foreach ($records as $row) {
                fputcsv($file, [
                    $no++,
                    $row->pegawai->nip ?? '-',
                    $row->pegawai->nama ?? '-',
                    $row->pegawai->divisi ?? '-',
                    $row->tanggal->format('d/m/Y'),
                    $row->jam_masuk ?? '-',
                    $row->jam_pulang ?? '-',
                    $row->status,
                    $row->formatted_durasi,
                    $row->ip_address ?? '-',
                    $row->keterangan ?? '-',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Tampilan cetak PDF / HTML laporan absensi
     */
    public function exportPdf(Request $request)
    {
        $query = Absensi::with('pegawai');
        if ($request->filled('tanggal')) {
            $query->where('tanggal', $request->input('tanggal'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $absensis = $query->orderBy('tanggal', 'desc')->get();
        $companyName = Setting::get('company_name', 'Sistem Absensi WiFi MikroTik');
        $companyAddress = Setting::get('company_address', 'Jl. Merdeka No. 100, Jakarta');

        return view('absensi.pdf', compact('absensis', 'companyName', 'companyAddress'));
    }
}
