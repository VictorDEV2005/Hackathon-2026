<?php

use App\Services\WaterAlertRules;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('hidromap:evaluate-alerts', function (): void {
    app(WaterAlertRules::class)->run();
    $this->info('Reglas de alertas evaluadas.');
});

Schedule::command('hidromap:evaluate-alerts')->hourly()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
