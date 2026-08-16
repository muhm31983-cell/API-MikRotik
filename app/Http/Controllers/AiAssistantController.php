<?php

namespace App\Http\Controllers;

use App\Models\AiAnalysis;
use App\Models\AuditLog;
use App\Models\MikrotikDevice;
use App\Services\AiTroubleshootingService;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    protected AiTroubleshootingService $aiService;

    public function __construct(AiTroubleshootingService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Halaman utama AI Assistant.
     */
    public function index()
    {
        $devices    = MikrotikDevice::orderBy('name')->get();
        $recentLogs = AiAnalysis::with('device', 'user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('ai-assistant.index', compact('devices', 'recentLogs'));
    }

    /**
     * Jalankan diagnosa AI (AJAX endpoint).
     */
    public function diagnose(Request $request)
    {
        set_time_limit(180);
        ini_set('max_execution_time', '180');

        try {
            $validated = $request->validate([
                'device_id'  => ['required', 'exists:mikrotik_devices,id'],
                'user_query' => ['nullable', 'string', 'max:1000'],
            ]);

            $device   = MikrotikDevice::findOrFail($validated['device_id']);
            $analysis = $this->aiService->analyzeNetworkIssue($device, $validated['user_query'] ?? '');

            return response()->json([
                'success'  => true,
                'analysis' => $analysis,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('AI diagnose error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Approve rekomendasi AI dan jalankan command (AJAX endpoint).
     */
    public function executeCommand(Request $request)
    {
        $validated = $request->validate([
            'analysis_id' => ['required', 'exists:ai_analyses,id'],
            'commands'    => ['required', 'array', 'min:1'],
            'commands.*'  => ['required', 'string'],
        ]);

        $record = AiAnalysis::findOrFail($validated['analysis_id']);
        $device = $record->device;

        if (!$device) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.'], 404);
        }

        // Tandai sebagai approved
        $record->update([
            'approval_status' => 'approved',
            'approved_by'     => auth()->id(),
            'approved_at'     => now(),
        ]);

        AuditLog::log(
            'AI_COMMAND_APPROVED',
            'AI-Troubleshooting',
            $device->id,
            ['analysis_id' => $record->id],
            ['commands' => $validated['commands'], 'approved_by' => auth()->id()],
            'SUCCESS'
        );

        $result = $this->aiService->executeApprovedCommand($record, $validated['commands'], $device);

        return response()->json([
            'success' => $result['success'],
            'result'  => $result,
        ]);
    }

    /**
     * Tolak rekomendasi AI (AJAX endpoint).
     */
    public function rejectCommand(Request $request)
    {
        $validated = $request->validate([
            'analysis_id' => ['required', 'exists:ai_analyses,id'],
        ]);

        $record = AiAnalysis::findOrFail($validated['analysis_id']);
        $record->update([
            'approval_status' => 'rejected',
            'approved_by'     => auth()->id(),
            'approved_at'     => now(),
        ]);

        AuditLog::log('AI_COMMAND_REJECTED', 'AI-Troubleshooting', $record->device_id, null, null, 'REJECTED');

        return response()->json(['success' => true, 'message' => 'Rekomendasi ditolak.']);
    }
}
