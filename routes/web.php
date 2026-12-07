<?php

use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;

// Página inicial da plataforma (completa na etapa E9)
Route::get('/', HomeController::class)->name('home');

// Área do administrador do time (telas provisórias da etapa E0)
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
});

// Área do administrador da plataforma (telas provisórias da etapa E0)
Route::middleware(['auth', 'platform.admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::view('/', 'platform.dashboard')->name('dashboard');
});
