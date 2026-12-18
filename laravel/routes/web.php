<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PostureMonitoringController;

Route::get('/', fn () => redirect()->route('monitoring.index'));
Route::get('/monitoring', [PostureMonitoringController::class, 'index'])->name('monitoring.index');
Route::post('/monitoring/analyze', [PostureMonitoringController::class, 'analyze'])->name('monitoring.analyze');
Route::post('/monitoring/dataset', [PostureMonitoringController::class, 'dataset'])->name('monitoring.dataset');
Route::post('/monitoring/save', [PostureMonitoringController::class, 'save'])->name('monitoring.save');
