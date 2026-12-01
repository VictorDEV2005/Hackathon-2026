<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\PrototypeController;
use App\Http\Controllers\ReservoirController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/prototipo/dashboard');
Route::get('/prototipo/{section}', [PrototypeController::class, 'show'])->name('prototype.show');
Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');
Route::get('/inicio', LandingController::class)->name('landing');
