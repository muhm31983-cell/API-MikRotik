<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ConfigurationBackup;
use App\Models\MikrotikDevice;
use App\Services\ConfigManagerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    protected $configService;

    public function __construct(ConfigManagerService $configService)
    {
        $this->configService = $configService;
    }

    public function index(Request $request)
    {
        $query = ConfigurationBackup::with(['device', 'creator']);

        if ($request->filled('device_id')) {
            $query->where('device_id', $request->input('device_id'));
        }

        $backups = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();

        return view('backups.index', compact('backups', 'devices'));
    }

    public function createBackup(Request $request)
    {
        $validated = $request->validate([
            'device_id'   => ['required', 'exists:mikrotik_devices,id'],
            'backup_type' => ['required', 'in:rsc_export,binary_backup'],
        ]);

        $device = MikrotikDevice::findOrFail($validated['device_id']);
        
        try {
            $backup = $this->configService->createBackup($device, $validated['backup_type']);
            return redirect()->route('backups.index')->with('success', "Backup '{$backup->filename}' berhasil dibuat.");
        } catch (\Exception $e) {
            return redirect()->route('backups.index')->with('error', "Gagal membuat backup: " . $e->getMessage());
        }
    }

    public function download($id)
    {
        $backup = ConfigurationBackup::findOrFail($id);
        if (Storage::disk('local')->exists($backup->file_path)) {
            return Storage::disk('local')->download($backup->file_path, $backup->filename);
        }
        return redirect()->back()->with('error', 'File backup tidak ditemukan.');
    }

    public function destroy($id)
    {
        $backup = ConfigurationBackup::findOrFail($id);
        if (Storage::disk('local')->exists($backup->file_path)) {
            Storage::disk('local')->delete($backup->file_path);
        }
        $backup->delete();

        AuditLog::log('DELETE_BACKUP', 'Configuration', $backup->device_id, null, ['filename' => $backup->filename]);

        return redirect()->route('backups.index')->with('success', 'File backup berhasil dihapus.');
    }
}
