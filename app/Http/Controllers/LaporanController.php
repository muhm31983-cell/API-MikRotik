<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pegawai;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $tz = Setting::get('timezone', 'Asia/Jakarta');
        date_default_timezone_set($tz);

        $period = $request->input('periode', 'bulan'); // hari, minggu, bulan, tahun, kustom
        $startDate = null;
        $endDate = null;

        if ($period === 'hari') {
            $startDate = Carbon::now($tz)->toDateString();
            $endDate = Carbon::now($tz)->toDateString();
        } elseif ($period === 'minggu') {
            $startDate = Carbon::now($tz)->startOfWeek()->toDateString();
            $endDate = Carbon::now($tz)->endOfWeek()->toDateString();
        } elseif ($period === 'bulan') {
            $startDate = $request->input('start_date', Carbon::now($tz)->startOfMonth()->toDateString());
            $endDate = $request->input('end_date', Carbon::now($tz)->endOfMonth()->toDateString());
        } elseif ($period === 'tahun') {
            $startDate = Carbon::now($tz)->startOfYear()->toDateString();
            $endDate = Carbon::now($tz)->endOfYear()->toDateString();
        } elseif ($period === 'kustom') {
            $startDate = $request->input('start_date', Carbon::now($tz)->startOfMonth()->toDateString());
            $endDate = $request->input('end_date', Carbon::now($tz)->toDateString());
        }

        $query = Absensi::with('pegawai')
            ->whereBetween('tanggal', [$startDate, $endDate]);

        if ($request->filled('pegawai_id')) {
            $query->where('pegawai_id', $request->input('pegawai_id'));
        }

        if ($request->filled('divisi')) {
            $query->whereHas('pegawai', function ($q) use ($request) {
                $q->where('divisi', $request->input('divisi'));
            });
        }

        $records = $query->orderBy('tanggal', 'asc')->get();

        // Ringkasan Statistik
        $totalRecord = $records->count();
        $totalHadir = $records->where('status', 'HADIR')->count();
        $totalTerlambat = $records->where('status', 'TERLAMBAT')->count();
        $totalIzin = $records->where('status', 'IZIN')->count();
        $totalSakit = $records->where('status', 'SAKIT')->count();
        $totalAlpha = $records->where('status', 'ALPHA')->count();

        // Rekapitulasi per Pegawai
        $pegawaiSummary = [];
        $allPegawai = Pegawai::where('status', true);
        if ($request->filled('divisi')) {
            $allPegawai->where('divisi', $request->input('divisi'));
        }
        if ($request->filled('pegawai_id')) {
            $allPegawai->where('id', $request->input('pegawai_id'));
        }
        $pegawaiList = $allPegawai->orderBy('nama', 'asc')->get();

        foreach ($pegawaiList as $peg) {
            $pegRecords = $records->where('pegawai_id', $peg->id);
            $pegawaiSummary[] = [
                'pegawai'   => $peg,
                'hadir'     => $pegRecords->where('status', 'HADIR')->count(),
                'terlambat' => $pegRecords->where('status', 'TERLAMBAT')->count(),
                'izin'      => $pegRecords->where('status', 'IZIN')->count(),
                'sakit'     => $pegRecords->where('status', 'SAKIT')->count(),
                'alpha'     => $pegRecords->where('status', 'ALPHA')->count(),
                'total'     => $pegRecords->count(),
            ];
        }

        $divisis = Pegawai::whereNotNull('divisi')->select('divisi')->distinct()->pluck('divisi');
        $pegawais = Pegawai::where('status', true)->orderBy('nama', 'asc')->get();

        return view('laporan.index', compact(
            'period',
            'startDate',
            'endDate',
            'records',
            'totalRecord',
            'totalHadir',
            'totalTerlambat',
            'totalIzin',
            'totalSakit',
            'totalAlpha',
            'pegawaiSummary',
            'divisis',
            'pegawais'
        ));
    }

    public function exportExcel(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $query = Absensi::with('pegawai')
            ->whereBetween('tanggal', [$startDate, $endDate]);

        if ($request->filled('divisi')) {
            $query->whereHas('pegawai', function ($q) use ($request) {
                $q->where('divisi', $request->input('divisi'));
            });
        }

        $records = $query->orderBy('tanggal', 'asc')->get();

        $filename = "laporan_absensi_{$startDate}_sampai_{$endDate}.csv";

        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$filename}",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, ['No', 'NIP', 'Nama Pegawai', 'Divisi', 'Tanggal', 'Jam Masuk', 'Jam Pulang', 'Status', 'Durasi', 'Keterangan']);

            $no = 1;
            foreach ($records as $r) {
                fputcsv($file, [
                    $no++,
                    $r->pegawai->nip ?? '-',
                    $r->pegawai->nama ?? '-',
                    $r->pegawai->divisi ?? '-',
                    $r->tanggal->format('d/m/Y'),
                    $r->jam_masuk ?? '-',
                    $r->jam_pulang ?? '-',
                    $r->status,
                    $r->formatted_durasi,
                    $r->keterangan ?? '-',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $records = Absensi::with('pegawai')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->orderBy('tanggal', 'asc')
            ->get();

        $companyName = Setting::get('company_name', 'Sistem Absensi WiFi MikroTik');
        $companyAddress = Setting::get('company_address', 'Jl. Merdeka No. 100, Jakarta');

        return view('laporan.pdf', compact('records', 'startDate', 'endDate', 'companyName', 'companyAddress'));
    }
}
