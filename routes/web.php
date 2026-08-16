<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ConfigManagementController;
use App\Http\Controllers\DashboardNocController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\InterfaceController;
use App\Http\Controllers\InternetMonitorController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TopologyController;
use App\Http\Controllers\TrafficController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Redirect root to dashboard or login
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Temporary: Railway debug endpoint - REMOVE after testing
Route::get('/railway-debug', function () {
    $users = \App\Models\User::select('id', 'name', 'email', 'status', 'role_id')->get();
    $roles = \App\Models\Role::all();
    $tables = \Illuminate\Support\Facades\DB::select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");

    // Test password verification for bahali@noc.com
    $bahali = \App\Models\User::where('email', 'bahali@noc.com')->first();
    $passwordCheck = $bahali ? \Illuminate\Support\Facades\Hash::check('password', $bahali->password) : 'user not found';

    return response()->json([
        'app_env'        => config('app.env'),
        'app_url'        => config('app.url'),
        'db_connection'  => config('database.default'),
        'session_driver' => config('session.driver'),
        'tables'         => array_map(fn($t) => $t->name, $tables),
        'users'          => $users,
        'roles'          => $roles,
        'bahali_exists'  => $bahali ? true : false,
        'bahali_password_ok' => $passwordCheck,
        'bahali_status'  => $bahali->status ?? null,
    ]);
});

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Routes for Admin/Operator/Viewer
Route::middleware(['auth'])->group(function () {
    // 1. Dashboard NOC
    Route::get('/dashboard', [DashboardNocController::class, 'index'])->name('dashboard');

    // 2. Multi-Device Management
    Route::resource('devices', DeviceController::class);
    Route::post('/devices/{id}/test', [DeviceController::class, 'testConnection'])->name('devices.test');

    // 3. Realtime Interface Monitoring
    Route::get('/interfaces', [InterfaceController::class, 'index'])->name('interfaces.index');

    // 4. Traffic Graphs & Bandwidth
    Route::get('/traffic', [TrafficController::class, 'index'])->name('traffic.index');

    // 5. Internet SLA Monitoring
    Route::get('/internet', [InternetMonitorController::class, 'index'])->name('internet.index');
    Route::post('/internet/{deviceId}/ping', [InternetMonitorController::class, 'runPing'])->name('internet.ping');

    // 6. Network Topology Visualizer
    Route::get('/topology', [TopologyController::class, 'index'])->name('topology.index');

    // 7. Alert System & Rules
    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/{id}/acknowledge', [AlertController::class, 'acknowledge'])->name('alerts.acknowledge');
    Route::post('/alerts/{id}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');
    Route::get('/alert-rules', [AlertController::class, 'rulesIndex'])->name('alert-rules.index');
    Route::post('/alert-rules', [AlertController::class, 'rulesStore'])->name('alert-rules.store');

    // 8. Incident Management Lifecycle
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');
    Route::post('/incidents/{id}/status', [IncidentController::class, 'updateStatus'])->name('incidents.update-status');

    // 9. Security Anomaly & Threat Detection
    Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
    Route::post('/security/scan/{deviceId}', [SecurityController::class, 'scanNow'])->name('security.scan');
    Route::post('/security/{id}/status', [SecurityController::class, 'updateThreatStatus'])->name('security.update-status');

    // 10. Auto Configuration & Diff Viewer
    Route::get('/configuration', [ConfigManagementController::class, 'index'])->name('configuration.index');
    Route::get('/configuration/diff', [ConfigManagementController::class, 'diff'])->name('configuration.diff');
    Route::post('/configuration/apply', [ConfigManagementController::class, 'applyTemplate'])->name('configuration.apply');

    // 11. Configuration Backups & Downloads
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'createBackup'])->name('backups.store');
    Route::get('/backups/{id}/download', [BackupController::class, 'download'])->name('backups.download');
    Route::delete('/backups/{id}', [BackupController::class, 'destroy'])->name('backups.destroy');

    // 12. Safe Auto Discovery Scanner
    Route::get('/discovery', [DiscoveryController::class, 'index'])->name('discovery.index');
    Route::post('/discovery/scan', [DiscoveryController::class, 'scan'])->name('discovery.scan');
    Route::post('/discovery/neighbors', [DiscoveryController::class, 'scanNeighbors'])->name('discovery.neighbors');
    Route::post('/discovery/neighbors/import', [DiscoveryController::class, 'importNeighbor'])->name('discovery.neighbors.import');

    // 13. AI Troubleshooting Assistant & Root Cause Analysis
    Route::get('/ai-assistant', [AiAssistantController::class, 'index'])->name('ai-assistant.index');
    Route::post('/ai-assistant/diagnose', [AiAssistantController::class, 'diagnose'])->name('ai-assistant.diagnose');
    Route::post('/ai-assistant/execute', [AiAssistantController::class, 'executeCommand'])->name('ai-assistant.execute');
    Route::post('/ai-assistant/reject', [AiAssistantController::class, 'rejectCommand'])->name('ai-assistant.reject');



    // 14. Reports & Exports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');

    // 15. User Management (RBAC)
    Route::resource('users', UserController::class);

    // 16. Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // 17. Settings & Thresholds
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
});
