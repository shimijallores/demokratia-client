<?php

use App\Http\Controllers\Admin\CandidateController as AdminCandidateController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExportController as AdminExportController;
use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\TransmissionController as AdminTransmissionController;
use App\Http\Controllers\BallotController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BallotController::class, 'index'])->name('ballot');

Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/candidates', [AdminCandidateController::class, 'index'])->name('admin.candidates.index');
    Route::get('/transmission', [AdminTransmissionController::class, 'index'])->name('admin.transmission.index');
    Route::post('/transmit', [AdminTransmissionController::class, 'transmit'])->name('admin.transmission.transmit');
    Route::post('/export', [AdminTransmissionController::class, 'export'])->name('admin.transmission.export');
    Route::get('/export', [AdminExportController::class, 'index'])->name('admin.export.index');
    Route::get('/export/csv', [AdminExportController::class, 'csv'])->name('admin.export.csv');
    Route::get('/logs', [AdminLogController::class, 'index'])->name('admin.logs.index');
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('admin.settings.index');
});
