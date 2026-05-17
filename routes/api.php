<?php

use App\Http\Controllers\Api\BallotController as ApiBallotController;
use App\Http\Controllers\Api\CandidateImportController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\TransmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/candidates', [ApiBallotController::class, 'candidates'])->name('api.candidates');
Route::post('/ballot/submit', [ApiBallotController::class, 'submit'])->name('api.ballot.submit');
Route::get('/ballot/status/{id}', [ApiBallotController::class, 'status'])->name('api.ballot.status');
Route::post('/candidates/import', [CandidateImportController::class, 'store'])->name('api.candidates.import');

Route::post('/ballot/transmit', [TransmissionController::class, 'transmit'])->name('api.ballot.transmit');
Route::post('/ballot/transmit/init', [TransmissionController::class, 'init'])->name('api.ballot.transmit.init');
Route::post('/ballot/transmit/chunk', [TransmissionController::class, 'chunk'])->name('api.ballot.transmit.chunk');
Route::post('/ballot/transmit/finalize', [TransmissionController::class, 'finalize'])->name('api.ballot.transmit.finalize');
Route::post('/ballot/export', [TransmissionController::class, 'export'])->name('api.ballot.export');
Route::get('/ballot/export/download', [TransmissionController::class, 'download'])->name('api.ballot.export.download');

Route::patch('/settings', [SettingsController::class, 'update'])->name('api.settings.update');
