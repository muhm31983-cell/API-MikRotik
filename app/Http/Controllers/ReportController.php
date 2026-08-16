<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Incident;
use App\Models\MikrotikDevice;
use App\Models\SecurityThreat;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $devices = MikrotikDevice::all();
        $totalIncidents = Incident::whereBetween('detected_at', [$startDate, $endDate])->count();
        $resolvedIncidents = Incident::whereBetween('detected_at', [$startDate, $endDate])->whereIn('status', ['RESOLVED', 'CLOSED'])->count();
        $totalAlerts = Alert::whereBetween('created_at', [$startDate, $endDate])->count();
        $totalThreats = SecurityThreat::whereBetween('created_at', [$startDate, $endDate])->count();

        $incidents = Incident::with('device')->whereBetween('detected_at', [$startDate, $endDate])->orderBy('detected_at', 'desc')->get();

        return view('reports.index', compact(
            'startDate',
            'endDate',
            'devices',
            'totalIncidents',
            'resolvedIncidents',
            'totalAlerts',
            'totalThreats',
            'incidents'
        ));
    }

    public function exportCsv(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $incidents = Incident::with('device')->whereBetween('detected_at', [$startDate, $endDate])->orderBy('detected_at', 'desc')->get();

        $filename = "noc_report_{$startDate}_to_{$endDate}.csv";

        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$filename}",
        ];

        $callback = function () use ($incidents) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Kode Tiket', 'Perangkat', 'Judul Insiden', 'Keparahan', 'Status', 'Waktu Deteksi', 'Akar Masalah']);

            foreach ($incidents as $inc) {
                fputcsv($file, [
                    $inc->incident_code,
                    $inc->device->name ?? '-',
                    $inc->title,
                    $inc->severity,
                    $inc->status,
                    $inc->detected_at->format('d/m/Y H:i'),
                    $inc->root_cause ?? '-',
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

        $incidents = Incident::with('device')->whereBetween('detected_at', [$startDate, $endDate])->orderBy('detected_at', 'desc')->get();
        $companyName = Setting::get('company_name', 'Network Operations Center (NOC)');

        return view('reports.pdf', compact('incidents', 'startDate', 'endDate', 'companyName'));
    }
}
