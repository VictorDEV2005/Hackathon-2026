<?php

use App\Http\Controllers\EnvironmentalController;
use App\Http\Controllers\EnvironmentalSessionController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\PrototypeController;
use App\Http\Controllers\ReservoirController;
use App\Http\Controllers\SurveyModelController;
use App\Http\Controllers\WaterController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [EnvironmentalSessionController::class, 'create']);
Route::get('/inicio', LandingController::class)->name('landing');
Route::middleware('auth')->group(function (): void {
    Route::get('/hidromap-3d/modelo/{facility}', [SurveyModelController::class, 'show'])
        ->whereNumber('facility')->name('survey-model.show');
    Route::get('/prototipo/{section}', [PrototypeController::class, 'show'])->name('prototype.show');
    Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
    Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');
    Route::get('/dashboard', fn (Request $request) => redirect()->route('prototype.show', [
        'section' => 'dashboard',
        'installation' => $request->query('installation', $request->query('facility_id')),
        'month' => $request->query('month', $request->query('period')),
        'compare_period' => $request->query('compare_period'),
    ]))->name('dashboard.index');
    Route::get('/lecturas/registrar', fn () => redirect()->route('prototype.show', 'consumo'))->name('readings.create');
    Route::get('/prototipo/medidores/{meter}', fn (int $meter) => redirect()->route('prototype.show', [
        'section' => 'medidores', 'meter' => $meter,
    ]))->whereNumber('meter')->name('meters.show');
});

Route::get('/acceso-ambiental', [EnvironmentalSessionController::class, 'create'])->name('login');
Route::post('/acceso-ambiental', [EnvironmentalSessionController::class, 'store'])->middleware('throttle:5,1')->name('environment.login');
Route::get('/acceso-ambiental/empresa', [EnvironmentalSessionController::class, 'companies'])->name('login.company');
Route::post('/acceso-ambiental/empresa', [EnvironmentalSessionController::class, 'selectCompany'])->middleware('throttle:10,1')->name('login.company.store');
Route::view('/recuperar-contrasena', 'prototype.password-recovery')->name('password.request');
Route::post('/recuperar-contrasena', [PasswordRecoveryController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
Route::get('/restablecer-contrasena/{token}', fn (string $token) => view('prototype.password-recovery', compact('token')))->name('password.reset');
Route::post('/restablecer-contrasena', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');

Route::middleware('auth')->prefix('gestion')->group(function (): void {
    Route::post('/{operation}', [WaterController::class, 'store'])->whereIn('operation', [
        'facility', 'area', 'meter', 'reading', 'organization', 'target', 'rate', 'membership', 'alert', 'incident', 'event', 'report',
    ])->name('water.store');
    Route::get('/lectura/{id}', [WaterController::class, 'reading'])->whereNumber('id')->name('water.reading');
    Route::get('/reporte/{id}', [WaterController::class, 'report'])->whereNumber('id')->name('water.report');
    Route::get('/evidencia/{type}/{id}', [WaterController::class, 'evidence'])
        ->whereIn('type', ['reading', 'event'])->whereNumber('id')->name('water.evidence');
});
Route::middleware('auth')->prefix('ambiental')->group(function (): void {
    Route::post('/salir', [EnvironmentalSessionController::class, 'destroy'])->name('environment.logout');
    Route::get('/datos', [EnvironmentalController::class, 'index'])->name('environment.data');
    Route::post('/datos/{operation}', [EnvironmentalController::class, 'store'])
        ->whereIn('operation', ['point', 'sampling', 'measurement', 'criterion', 'laboratory', 'study', 'report'])->name('environment.store');
    Route::get('/evidencia/{type}/{id}', [EnvironmentalController::class, 'evidence'])
        ->whereIn('type', ['laboratory', 'sample'])->whereNumber('id')->name('environment.evidence');
});
