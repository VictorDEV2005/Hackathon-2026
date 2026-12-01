<?php

use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\PrototypeController;
use App\Http\Controllers\ReservoirController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/prototipo/dashboard');
Route::get('/prototipo/configuracion', [ConfigurationController::class, 'show'])->name('configuration.show');
Route::get('/prototipo/{section}', [PrototypeController::class, 'show'])->name('prototype.show');
Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');
