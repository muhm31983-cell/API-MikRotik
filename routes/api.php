<?php

use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Controllers\Api\NocApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::name('api.')->group(function () {
    Route::get('/devices', [NocApiController::class, 'getDevices'])->name('devices');
    Route::get('/devices/{id}/health', [NocApiController::class, 'getDeviceHealth'])->name('devices.health');
    Route::get('/alerts', [NocApiController::class, 'getAlerts'])->name('alerts');
    Route::get('/incidents', [NocApiController::class, 'getIncidents'])->name('incidents');
    Route::post('/devices/{id}/poll', [NocApiController::class, 'pollDevice'])->name('devices.poll');

    // Legacy WiFi Attendance Endpoints
    Route::get('/attendance', [AttendanceApiController::class, 'getAttendance'])->name('attendance');
    Route::get('/attendance/today', [AttendanceApiController::class, 'getToday'])->name('attendance.today');
    Route::get('/monitoring', [AttendanceApiController::class, 'getMonitoring'])->name('monitoring');
    Route::post('/mikrotik/test', [AttendanceApiController::class, 'testMikrotik'])->name('mikrotik.test');
    Route::post('/attendance/sync', [AttendanceApiController::class, 'syncAttendance'])->name('attendance.sync');
});
