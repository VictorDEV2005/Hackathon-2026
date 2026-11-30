<?php

use App\Http\Controllers\ReservoirController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/presas');
Route::get('/presas', [ReservoirController::class, 'index'])->name('reservoirs.index');
Route::get('/presas/{reservoir}', [ReservoirController::class, 'show'])->name('reservoirs.show');
