<?php

use App\Http\Controllers\PrototypeController;
use App\Http\Controllers\ReservoirController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/prototipo/dashboard');
Route::get('/prototipo/{section}', [PrototypeController::class, 'show'])->name('prototype.show');
Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');

Route::get('/', fn () => redirect()->route('dashboard.index'));

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

Route::get('/lecturas/registrar', fn () => redirect()->route('dashboard.index')->with('status', 'Acceso directo al formulario de captura de lecturas (RF-06).'))
    ->name('readings.create');

Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{id}', [ReservoirController::class, 'show'])->name('reservoirs.show');