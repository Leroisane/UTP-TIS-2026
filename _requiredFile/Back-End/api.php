<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContainerController;

// Rute untuk mendapatkan semua kontainer
Route::get('/containers', [ContainerController::class, 'index']);

// Rute pencarian berdasarkan type atau min_weight [cite: 18]
Route::get('/containers/search', [ContainerController::class, 'search']);

// Rute nested resource untuk log perjalanan [cite: 20]
Route::get('/containers/{id}/logs', [ContainerController::class, 'showLogs']);

// Rute untuk menambah kontainer baru [cite: 28]
Route::post('/containers', [ContainerController::class, 'store']);

// Rute untuk mengubah status menjadi Archived (Partial Update) [cite: 29]
Route::patch('/containers/{id}/archive', [ContainerController::class, 'archive']);

// Rute untuk menghapus kontainer [cite: 30]
Route::delete('/containers/{id}', [ContainerController::class, 'destroy']);