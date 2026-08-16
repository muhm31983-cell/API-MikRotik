<?php

namespace App\Services;

use App\Models\AiAnalysis;
use App\Models\AuditLog;
use App\Models\MikrotikDevice;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * AiTroubleshootingService
 *
 * Orkestrasi alur:
 * Telemetry → Normalisasi → Prompt Engineering → Gemini API → Parse → Simpan → Return
 */
class AiTroubleshootingService
{
    protected TelemetryService $telemetry;
    protected GeminiService    $gemini;

    // Whitelist RouterOS commands yang boleh dieksekusi via AI approval
    protected array $commandWhitelist = [
        '/ip/firewall/filter/add',
        '/ip/firewall/address-list/add',
        '/interface/set',
        '/ip/dns/set',
        '/system/reboot',
        '/ip/arp/flush',
        '/ip/dhcp-server/lease/remove',
        '/queue/simple/set',
        '/queue/simple/add',
        '/ip/route/add',
        '/ip/route/remove',
        '/tool/ping',
    ];

    public function __construct(TelemetryService $telemetry, GeminiService $gemini)
    {
        $this->telemetry = $telemetry;
        $this->gemini    = $gemini;
    }

    /**
     * Jalankan diagnosa AI lengkap untuk sebuah device.
     */
    public function analyzeNetworkIssue(MikrotikDevice $device, string $userQuery = ''): array
    {
        @set_time_limit(180);

        // 1. Kumpulkan & normalisasi telemetry
        $snapshot = $this->telemetry->buildNormalizedSnapshot($device);

        // 2. Bangun prompt untuk Gemini
        $prompt = $this->buildPrompt($snapshot, $userQuery);

        // 3. Simpan record awal (in-progress)
        $record = AiAnalysis::create([
            'device_id'         => $device->id,
            'user_id'           => auth()->id(),
            'user_query'        => $userQuery ?: null,
            'telemetry_snapshot' => $snapshot,
            'status'            => 'processing',
            'approval_status'   => 'not_required',
        ]);

        try {
            // 4. Kirim ke Gemini
            $result = $this->gemini->generateJson($prompt);

            // 5. Validasi & normalisasi response Gemini
            $parsed = $this->parseGeminiResponse($result);

            // 6. Update record dengan hasil analisis
            $record->update([
                'gemini_response'        => $result,
                'status'                 => $parsed['status'],
                'severity'               => $parsed['severity'],
                'problem'                => $parsed['problem'],
                'evidence'               => $parsed['evidence'],
                'baseline_comparison'    => $parsed['baseline_comparison'],
                'root_cause_hypothesis'  => $parsed['root_cause_hypothesis'],
                'confidence'             => $parsed['confidence'],
                'risk'                   => $parsed['risk'],
                'recommended_actions'    => $parsed['recommended_actions'],
                'verification_steps'     => $parsed['verification_steps'],
                'requires_human_approval' => $parsed['requires_human_approval'],
                'approval_status'        => $parsed['requires_human_approval'] ? 'pending' : 'not_required',
            ]);

            // 7. Audit log
            AuditLog::log(
                'AI_DIAGNOSE',
                'AI-Troubleshooting',
                $device->id,
                ['query' => $userQuery, 'snapshot_time' => $snapshot['snapshot_time']],
                ['status' => $parsed['status'], 'severity' => $parsed['severity'], 'confidence' => $parsed['confidence']],
                'SUCCESS'
            );

            return array_merge($parsed, [
                'analysis_id'       => $record->id,
                'device_name'       => $device->name,
                'device_ip'         => $device->ip,
                'snapshot_time'     => $snapshot['snapshot_time'],
                'telemetry_summary' => $this->buildTelemetrySummary($snapshot),
                'gemini_active'     => true,
            ]);

        } catch (Exception $e) {
            Log::error("AI Analysis failed for device {$device->id}: " . $e->getMessage());

            $record->update([
                'status'       => 'error',
                'gemini_error' => $e->getMessage(),
            ]);

            AuditLog::log('AI_DIAGNOSE_ERROR', 'AI-Troubleshooting', $device->id, null, ['error' => $e->getMessage()], 'FAILED');

            // Fallback ke rule-based jika Gemini gagal
            return $this->ruleBased($device, $snapshot, $e->getMessage(), $record->id);
        }
    }

    /**
     * Eksekusi command yang sudah di-approve oleh administrator.
     */
    public function executeApprovedCommand(AiAnalysis $analysis, array $commandsToRun, MikrotikDevice $device): array
    {
        if ($analysis->approval_status !== 'approved') {
            return ['success' => false, 'message' => 'Command belum disetujui oleh administrator.'];
        }

        $configManager = app(ConfigManagerService::class);
        $executed      = [];
        $allSuccess    = true;

        // Capture before state
        $beforeState = $this->telemetry->buildNormalizedSnapshot($device);

        foreach ($commandsToRun as $cmdLine) {
            // Validasi command ada di whitelist
            $parsedCmd = $configManager->parseCommand($cmdLine);
            $cmdPath   = $parsedCmd['command'] ?? '';
            $allowed   = collect($this->commandWhitelist)->contains(fn($w) => str_starts_with($cmdPath, $w));

            if (!$allowed) {
                $executed[] = ['command' => $cmdLine, 'status' => 'BLOCKED', 'reason' => 'Command tidak ada di whitelist'];
                $allSuccess = false;
                continue;
            }

            try {
                $api = app(MikrotikRouterosApi::class);
                $api->connect($device->ip, $device->username, $device->password, $device->port);
                $response   = $api->comm($parsedCmd['command'], $parsedCmd['params']);
                $executed[] = ['command' => $cmdLine, 'status' => 'SUCCESS', 'response' => $response];
            } catch (Exception $e) {
                $executed[] = ['command' => $cmdLine, 'status' => 'FAILED', 'error' => $e->getMessage()];
                $allSuccess = false;
            }
        }

        // Capture after state
        $afterState = $this->telemetry->buildNormalizedSnapshot($device);

        $executionStatus = $allSuccess ? 'success' : (count($executed) > 0 ? 'partial' : 'failed');

        $analysis->update([
            'executed_commands'  => $commandsToRun,
            'execution_results'  => $executed,
            'execution_status'   => $executionStatus,
            'before_state'       => $beforeState,
            'after_state'        => $afterState,
        ]);

        AuditLog::log(
            'AI_COMMAND_EXECUTED',
            'AI-Troubleshooting',
            $device->id,
            $beforeState,
            $afterState,
            strtoupper($executionStatus)
        );

        return [
            'success'          => $allSuccess,
            'execution_status' => $executionStatus,
            'executed'         => $executed,
        ];
    }

    // ========================================================================
    // Prompt Engineering
    // ========================================================================

    protected function buildPrompt(array $snapshot, string $userQuery): string
    {
        $dev     = $snapshot['device'];
        $current = $snapshot['current'];
        $base    = $snapshot['baseline'];
        $alerts  = $snapshot['open_alerts'];
        $anomaly = $snapshot['anomaly_flags'];
        $ifaces  = $snapshot['interfaces'];
        $downIf  = $snapshot['down_interfaces'];
        $history = $snapshot['recent_metrics'];
        $slaHist = $snapshot['sla_history'];

        $alertText   = empty($alerts)  ? 'Tidak ada alert aktif.'
                     : implode("\n", array_map(fn($a) => "- [{$a['severity']}] {$a['message']} ({$a['created']})", $alerts));

        $anomalyText = empty($anomaly) ? 'Tidak ada anomali terdeteksi secara otomatis.'
                     : implode("\n", array_map(fn($a) => "- $a", $anomaly));

        $ifaceText   = empty($ifaces)  ? 'Data interface tidak tersedia.'
                     : implode("\n", array_map(fn($i) => "  {$i['name']}: {$i['status']} | RX:{$i['rx_mbps']}Mbps TX:{$i['tx_mbps']}Mbps", $ifaces));

        $historyText = empty($history) ? 'Data historis tidak tersedia.'
                     : implode("\n", array_map(fn($h) => "  [{$h['time']}] CPU:{$h['cpu']}% RAM:{$h['ram']}% Disk:{$h['disk']}%", $history));

        $slaText     = empty($slaHist) ? 'Data SLA tidak tersedia.'
                     : implode("\n", array_map(fn($s) => "  [{$s['time']}] Ping:{$s['ping_ms']}ms Loss:{$s['packet_loss']}% Status:{$s['status']}", $slaHist));

        $querySection = $userQuery
            ? "\n## Pertanyaan / Keluhan dari Administrator NOC:\n\"{$userQuery}\""
            : '';

        return <<<PROMPT
Kamu adalah AI Network Operations Center (NOC) Engineer yang sangat berpengalaman dalam troubleshooting jaringan MikroTik.
Tugasmu adalah menganalisis data telemetry jaringan yang diberikan, mendeteksi anomali, menentukan root cause, dan memberikan rekomendasi troubleshooting yang tepat dan aman.

Selalu kembalikan respons dalam format JSON yang valid. Jangan tambahkan text di luar JSON.{$querySection}

## Data Telemetry Perangkat

### Identitas Router
- Nama         : {$dev['name']}
- IP Address   : {$dev['ip']}
- Lokasi       : {$dev['location']}
- Model        : {$dev['model']}
- RouterOS     : {$dev['version']}
- Uptime       : {$dev['uptime']}
- Status Saat Ini: {$dev['status']}

### Kondisi Saat Ini
- CPU Load     : {$current['cpu_pct']}%
- RAM Usage    : {$current['ram_pct']}%
- Disk Usage   : {$current['disk_pct']}%
- Latency      : {$current['latency_ms']} ms
- Packet Loss  : {$current['packet_loss']}%
- Status SLA   : {$current['sla_status']}

### Baseline Normal (Rata-rata Historis)
- CPU Normal   : avg {$base['cpu_avg']}%, max {$base['cpu_max']}%
- RAM Normal   : avg {$base['ram_avg']}%, max {$base['ram_max']}%
- Latency Normal: avg {$base['latency_avg']}ms, max {$base['latency_max']}ms
- Packet Loss Normal: avg {$base['packet_loss_avg']}%

### Status Interface Jaringan
{$ifaceText}

### Riwayat Metrik Sistem (5 Data Terakhir)
{$historyText}

### Riwayat SLA Internet (10 Data Terakhir)
{$slaText}

### Alert Aktif
{$alertText}

### Anomali Terdeteksi Otomatis
{$anomalyText}

---

## Instruksi Analisis

Berdasarkan data di atas, lakukan analisis komprehensif dan kembalikan HANYA respons JSON dengan struktur berikut (tanpa markdown, tanpa backtick, hanya JSON murni):

{
  "status": "<normal | anomaly_detected | critical>",
  "severity": "<info | low | medium | high | critical>",
  "problem": "<deskripsi singkat masalah utama dalam 1 kalimat>",
  "evidence": [
    "<fakta telemetry yang mendukung diagnosa 1>",
    "<fakta telemetry yang mendukung diagnosa 2>"
  ],
  "baseline_comparison": [
    "<perbandingan kondisi saat ini vs baseline 1>",
    "<perbandingan kondisi saat ini vs baseline 2>"
  ],
  "root_cause_hypothesis": [
    {
      "hypothesis": "<kemungkinan penyebab>",
      "probability": "<low | medium | high>",
      "reasoning": "<alasan berdasarkan data yang tersedia>"
    }
  ],
  "confidence": <0.0 - 1.0, berdasarkan kualitas dan jumlah bukti>,
  "confidence_reasoning": "<alasan confidence level tersebut>",
  "risk": "<low | medium | high | critical>",
  "recommended_actions": [
    {
      "priority": <1-5>,
      "action": "<deskripsi tindakan>",
      "command": "<RouterOS command line yang akan dieksekusi, atau null jika manual>",
      "requires_approval": <true | false>,
      "risk_level": "<low | medium | high>",
      "expected_result": "<hasil yang diharapkan>"
    }
  ],
  "requires_human_approval": <true jika ada action dengan requires_approval=true, else false>,
  "verification_steps": [
    "<langkah verifikasi 1 setelah troubleshooting>",
    "<langkah verifikasi 2>"
  ],
  "summary_for_noc": "<ringkasan singkat dalam bahasa Indonesia untuk ditampilkan ke tim NOC>"
}

PENTING:
- Jika kondisi normal, tetap berikan analisis positif dan rekomendasi preventif.
- Jangan klaim penyebab pasti jika bukti belum cukup. Gunakan kata "kemungkinan" atau "diduga".
- Perintah RouterOS di field "command" harus spesifik dan valid. Contoh: "/ip firewall filter add chain=forward action=drop connection-state=invalid"
- Hanya rekomendasikan command yang aman dan reversible jika memungkinkan.
- Berikan analisis yang ringkas, akurat, dan langsung hasilkan JSON tanpa penalaran yang bertele-tele.
- Berikan analisis dalam konteks jaringan MikroTik di Indonesia.
PROMPT;
    }

    // ========================================================================
    // Parsing & Validasi Respons Gemini
    // ========================================================================

    protected function parseGeminiResponse(array $raw): array
    {
        return [
            'status'                  => $raw['status']                  ?? 'unknown',
            'severity'                => $raw['severity']                ?? 'info',
            'problem'                 => $raw['problem']                 ?? 'Tidak ada masalah terdeteksi.',
            'evidence'                => (array) ($raw['evidence']       ?? []),
            'baseline_comparison'     => (array) ($raw['baseline_comparison'] ?? []),
            'root_cause_hypothesis'   => (array) ($raw['root_cause_hypothesis'] ?? []),
            'confidence'              => (float)  ($raw['confidence']    ?? 0.5),
            'confidence_reasoning'    => $raw['confidence_reasoning']    ?? '',
            'risk'                    => $raw['risk']                    ?? 'low',
            'recommended_actions'     => (array) ($raw['recommended_actions'] ?? []),
            'requires_human_approval' => (bool)  ($raw['requires_human_approval'] ?? false),
            'verification_steps'      => (array) ($raw['verification_steps'] ?? []),
            'summary_for_noc'         => $raw['summary_for_noc']         ?? '',
        ];
    }

    // ========================================================================
    // Rule-Based Fallback (ketika Gemini tidak tersedia / error)
    // ========================================================================

    protected function ruleBased(MikrotikDevice $device, array $snapshot, string $errorMsg, ?int $analysisId = null): array
    {
        $current = $snapshot['current'];
        $down    = $snapshot['down_interfaces'];
        $alerts  = $snapshot['open_alerts'];

        $problem  = 'Kondisi Jaringan Normal';
        $severity = 'info';
        $evidence = [];
        $causes   = [];
        $actions  = [];

        if ($device->status === 'OFFLINE') {
            $problem  = "Router {$device->name} Unreachable / Offline";
            $severity = 'critical';
            $evidence[] = "Device tidak dapat dihubungi melalui MikroTik API.";
            $causes[]   = ['hypothesis' => 'Power failure atau link down', 'probability' => 'high', 'reasoning' => 'Status OFFLINE terdeteksi.'];
            $actions[]  = ['priority' => 1, 'action' => 'Cek fisik router dan koneksi jaringan.', 'command' => null, 'requires_approval' => false, 'risk_level' => 'low', 'expected_result' => 'Router kembali online.'];
        } elseif ($current['packet_loss'] > 20) {
            $problem  = "Packet Loss Tinggi ({$current['packet_loss']}%)";
            $severity = 'high';
            $evidence[] = "Packet loss {$current['packet_loss']}% terdeteksi pada uji SLA.";
            $causes[]   = ['hypothesis' => 'Gangguan ISP atau link WAN tidak stabil', 'probability' => 'high', 'reasoning' => 'Packet loss tinggi biasanya disebabkan masalah upstream.'];
            $actions[]  = ['priority' => 1, 'action' => 'Ping ke IP Gateway ISP dari terminal MikroTik.', 'command' => '/tool/ping address=8.8.8.8 count=10', 'requires_approval' => false, 'risk_level' => 'low', 'expected_result' => 'Identifikasi titik loss.'];
        } elseif ($current['cpu_pct'] > 85) {
            $problem  = "CPU Overload ({$current['cpu_pct']}%)";
            $severity = 'high';
            $evidence[] = "CPU load mencapai {$current['cpu_pct']}%.";
            $causes[]   = ['hypothesis' => 'DDoS / Port scan atau script loop', 'probability' => 'medium', 'reasoning' => 'CPU tinggi tanpa beban user yang jelas.'];
            $actions[]  = ['priority' => 1, 'action' => 'Periksa profil proses di RouterOS.', 'command' => null, 'requires_approval' => false, 'risk_level' => 'low', 'expected_result' => 'Identifikasi proses pemakan CPU.'];
        } elseif (!empty($down)) {
            $names    = implode(', ', array_column($down, 'name'));
            $problem  = "Interface DOWN: {$names}";
            $severity = 'medium';
            $evidence[] = "Interface [{$names}] berstatus DOWN.";
            $causes[]   = ['hypothesis' => 'Kabel terlepas atau perangkat lawan mati', 'probability' => 'high', 'reasoning' => 'Interface down umumnya fisik.'];
            $actions[]  = ['priority' => 1, 'action' => "Periksa kabel dan perangkat di port {$names}.", 'command' => null, 'requires_approval' => false, 'risk_level' => 'low', 'expected_result' => 'Interface kembali UP.'];
        } else {
            $evidence[] = "CPU: {$current['cpu_pct']}%, RAM: {$current['ram_pct']}%, Latency: {$current['latency_ms']}ms, Packet Loss: {$current['packet_loss']}%";
            $causes[]   = ['hypothesis' => 'Tidak ada kelainan kritis terdeteksi.', 'probability' => 'low', 'reasoning' => 'Semua parameter dalam batas normal.'];
            $actions[]  = ['priority' => 1, 'action' => 'Monitor grafik traffic secara berkala.', 'command' => null, 'requires_approval' => false, 'risk_level' => 'low', 'expected_result' => 'Kondisi stabil.'];
        }

        return [
            'analysis_id'            => $analysisId,
            'device_name'            => $device->name,
            'device_ip'              => $device->ip,
            'snapshot_time'          => $snapshot['snapshot_time'],
            'status'                 => $severity === 'info' ? 'normal' : 'anomaly_detected',
            'severity'               => $severity,
            'problem'                => $problem,
            'evidence'               => $evidence,
            'baseline_comparison'    => [],
            'root_cause_hypothesis'  => $causes,
            'confidence'             => 0.6,
            'confidence_reasoning'   => 'Analisis rule-based (Gemini tidak tersedia).',
            'risk'                   => $severity,
            'recommended_actions'    => $actions,
            'requires_human_approval' => false,
            'verification_steps'     => ['Monitor dashboard NOC selama 5 menit setelah tindakan.'],
            'summary_for_noc'        => $problem,
            'telemetry_summary'      => $this->buildTelemetrySummary($snapshot),
            'gemini_active'          => false,
            'gemini_error'           => $errorMsg,
        ];
    }

    protected function buildTelemetrySummary(array $snapshot): array
    {
        return [
            'cpu'         => $snapshot['current']['cpu_pct'],
            'ram'         => $snapshot['current']['ram_pct'],
            'disk'        => $snapshot['current']['disk_pct'],
            'latency_ms'  => $snapshot['current']['latency_ms'],
            'packet_loss' => $snapshot['current']['packet_loss'],
            'status'      => $snapshot['device']['status'],
            'down_ifaces' => count($snapshot['down_interfaces']),
            'open_alerts' => count($snapshot['open_alerts']),
        ];
    }
}
