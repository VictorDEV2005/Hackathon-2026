<?php

namespace App\Providers;

use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::createAssetPathsUsing(
            fn (string $path, ?bool $secure = null): string => '/'.ltrim($path, '/')
        );

        // El alcance por organización se aplica antes de recuperar el recurso:
        // uno de otra organización responde 404, igual que uno inexistente.
        Route::bind('meter', fn (string $code) => Meter::query()->visible()->where('code', $code)->firstOrFail());
        Route::bind('reading', fn (string $id) => MeterReading::query()->visible()->findOrFail($id));
    }
}
