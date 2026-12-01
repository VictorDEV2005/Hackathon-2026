<?php

use App\Services\WaterAlertRules;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('hidromap:evaluate-alerts', function (): void {
    app(WaterAlertRules::class)->run();
    $this->info('Reglas de alertas evaluadas.');
});

Schedule::command('hidromap:evaluate-alerts')->hourly()->withoutOverlapping();

Artisan::command('hidromap:check-database', function (): int {
    if (! extension_loaded('pdo_pgsql')) {
        $this->error('PHP no tiene cargada la extensión pdo_pgsql.');

        return 1;
    }

    try {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Configura DB_CONNECTION=pgsql.');

            return 1;
        }

        $this->line('Base configurada: '.$connection->getDatabaseName());
        $this->line('Esquema configurado: '.implode(', ', (array) $connection->getConfig('search_path')));
        $metadata = $connection->selectOne(<<<'SQL'
            SELECT current_database() AS database_name,
                   current_schema() AS schema_name,
                   to_regclass(format('%I.users', current_schema())) IS NOT NULL AS has_users,
                   to_regclass(format('%I.organization_user', current_schema())) IS NOT NULL AS has_memberships
            SQL);
    } catch (Throwable $exception) {
        $code = (string) $exception->getCode();
        $this->error('No se pudo conectar a PostgreSQL'.(preg_match('/^[0-9A-Z]{5}$/D', $code) ? " (SQLSTATE {$code})." : '.'));

        return 1;
    }

    $this->line('Base conectada: '.$metadata->database_name);
    $this->line('Esquema activo: '.($metadata->schema_name ?? 'ninguno'));
    if (! $metadata->has_users || ! $metadata->has_memberships) {
        $this->error('Faltan users u organization_user en el esquema activo. Verifica DB_SCHEMA y el proyecto antes de migrar.');

        return 1;
    }

    $this->info('Conexión correcta. El esquema activo tiene usuarios y membresías.');

    return 0;
})->purpose('Verifica PostgreSQL y el esquema de HidroMap sin modificar datos');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
