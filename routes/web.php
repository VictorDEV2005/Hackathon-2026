<?php

use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\ConsumptionController;
use App\Http\Controllers\MeterController;
use App\Http\Controllers\MeterHistoryController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\PrototypeController;
use App\Http\Controllers\ReservoirController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/prototipo/dashboard');
Route::get('/prototipo/configuracion', [ConfigurationController::class, 'show'])->name('configuration.show');
Route::get('/prototipo/consumo', [ConsumptionController::class, 'index'])->name('consumption.index');
Route::get('/prototipo/medidores', [MeterController::class, 'index'])->name('meters.index');
Route::get('/prototipo/medidores/nuevo', [MeterController::class, 'create'])->name('meters.create');
Route::post('/prototipo/medidores', [MeterController::class, 'store'])->name('meters.store');
Route::get('/prototipo/medidores/historial', [MeterHistoryController::class, 'index'])->name('meters.history');
Route::get('/prototipo/medidores/lecturas/{reading}', [ConsumptionController::class, 'reading'])->name('readings.show');
Route::post('/prototipo/medidores/lecturas', [MeterReadingController::class, 'store'])->name('readings.store');
Route::get('/prototipo/medidores/lecturas/{reading}/evidencia', [MeterReadingController::class, 'evidence'])->name('readings.evidence');
Route::get('/prototipo/medidores/{meter}/editar', [MeterController::class, 'edit'])->name('meters.edit');
Route::put('/prototipo/medidores/{meter}', [MeterController::class, 'update'])->name('meters.update');
Route::get('/prototipo/medidores/{meter}', [MeterController::class, 'show'])->name('meters.show');
Route::get('/prototipo/{section}', [PrototypeController::class, 'show'])->name('prototype.show');
Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');
