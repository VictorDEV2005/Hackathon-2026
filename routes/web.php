<?php

use App\Http\Controllers\EnvironmentalController;
use App\Http\Controllers\PrototypeController;
use App\Http\Controllers\ReservoirController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/prototipo/dashboard');
Route::get('/prototipo/{section}', [PrototypeController::class, 'show'])->name('prototype.show');
Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');

Route::prefix('ambiental')->name('environmental.')->controller(EnvironmentalController::class)->group(function () {
    Route::post('/puntos', 'storePoint')->name('points.store');
    Route::post('/mediciones', 'storeMeasurement')->name('measurements.store');
    Route::post('/criterios', 'storeCriterion')->name('criteria.store');
    Route::post('/muestreos', 'storeSample')->name('samples.store');
    Route::post('/informes', 'attachReport')->name('reports.store');
});
