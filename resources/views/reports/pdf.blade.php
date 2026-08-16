<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kinerja NOC Jaringan</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 2px 0 0 0; font-size: 10px; color: #666; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 5px 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; font-size: 10px; text-transform: uppercase; }
        .text-center { text-align: center; }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h1>{{ $companyName }}</h1>
        <h3 style="margin-top: 5px; margin-bottom: 0;">LAPORAN INCIDENT & PERFORMANCE NOC</h3>
        <p>Periode: {{ date('d/m/Y', strtotime($startDate)) }} s/d {{ date('d/m/Y', strtotime($endDate)) }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Kode Tiket</th>
                <th>Perangkat Router</th>
                <th>Judul Insiden</th>
                <th class="text-center">Severity</th>
                <th class="text-center">Status</th>
                <th class="text-center">Waktu Deteksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($incidents as $index => $inc)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $inc->incident_code }}</strong></td>
                    <td>{{ $inc->device->name ?? '-' }}</td>
                    <td>{{ $inc->title }}</td>
                    <td class="text-center"><strong>{{ $inc->severity }}</strong></td>
                    <td class="text-center">{{ $inc->status }}</td>
                    <td class="text-center">{{ $inc->detected_at->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 30px; float: right; text-align: center; width: 200px;">
        <p>Dicetak Pada: {{ date('d/m/Y H:i') }}</p>
        <br><br><br>
        <p>_______________________<br>NOC Administrator</p>
    </div>
</body>
</html>
