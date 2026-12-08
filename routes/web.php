<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DateTimeController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\PowerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');

Route::get('/system', [SystemController::class, 'index'])->name('system');

Route::get('/date-time', [DateTimeController::class, 'index'])->name('date-time');
Route::post('/date-time/sync', [DateTimeController::class, 'sync'])->name('date-time.sync');
Route::post('/date-time/automatic-sync', [DateTimeController::class, 'automaticSync'])->name('date-time.automatic-sync');

Route::get('/network', [NetworkController::class, 'index'])->name('network');
Route::post('/network/internet-test', [NetworkController::class, 'internetTest'])->name('network.internet-test');
Route::post('/network/ping', [NetworkController::class, 'ping'])->name('network.ping');
Route::post('/network/adapters', [NetworkController::class, 'adapter'])->name('network.adapter');
Route::post('/network/wifi', [NetworkController::class, 'wifi'])->name('network.wifi');

Route::get('/power', [PowerController::class, 'index'])->name('power');
Route::post('/power', [PowerController::class, 'perform'])->name('power.perform');
Route::post('/power/cancel', [PowerController::class, 'cancel'])->name('power.cancel');

Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance');
Route::get('/maintenance/security', [MaintenanceController::class, 'security'])->name('maintenance.security');
Route::get('/maintenance/services', [MaintenanceController::class, 'services'])->name('maintenance.services');
Route::post('/maintenance/tasks', [MaintenanceController::class, 'start'])->name('maintenance.tasks.start');
Route::get('/maintenance/tasks/{activityLog}', [MaintenanceController::class, 'progress'])->name('maintenance.tasks.progress');
Route::post('/maintenance/temp-files', [MaintenanceController::class, 'cleanTemporaryFiles'])->name('maintenance.temp-files');
Route::post('/maintenance/network-diagnostics', [MaintenanceController::class, 'networkDiagnostics'])->name('maintenance.network-diagnostics');

Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity');

Route::get('/reports', [ReportController::class, 'index'])->name('reports');
Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show')->where('report', ReportController::FILE_PATTERN);
Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download')->where('report', ReportController::FILE_PATTERN);
Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy')->where('report', ReportController::FILE_PATTERN);

Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
