<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MonitoringController;

Route::get('/', [MonitoringController::class, 'index'])->name('monitoring.dashboard');
Route::get('/instansi', [MonitoringController::class, 'agencies'])->name('monitoring.agencies');
Route::get('/formasi', [MonitoringController::class, 'formations'])->name('monitoring.formations');
Route::get('/formasi/{id}', [MonitoringController::class, 'formationDetail'])->name('monitoring.formations.show');
Route::get('/sinkronisasi', [MonitoringController::class, 'syncRuns'])->name('monitoring.sync-runs');
