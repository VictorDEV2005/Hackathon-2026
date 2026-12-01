<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ImportSurveyModel extends Command
{
    protected $signature = 'hidromap:import-model {file : Ruta local del GLB} {organization : Identificador de empresa} {facility : Código de instalación}';

    protected $description = 'Vincula un modelo GLB privado a una instalación de HidroMap';

    public function handle(): int
    {
        $file = $this->argument('file');
        $stream = is_file($file) ? fopen($file, 'rb') : false;
        if (! $stream) {
            $this->error('No se pudo abrir el archivo GLB.');

            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        $newPath = null;
        try {
            $this->validateGlb($stream);
            rewind($stream);
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            $digest = hash_final($hash);
            rewind($stream);

            DB::transaction(function () use ($disk, $stream, $digest, &$newPath): void {
                $site = DB::table('facilities')->join('organizations', 'organizations.id', '=', 'facilities.organization_id')
                    ->where('organizations.slug', $this->argument('organization'))->where('facilities.code', $this->argument('facility'))
                    ->where('facilities.is_active', true)->lockForUpdate()->first(['facilities.id', 'facilities.organization_id']);
                if (! $site) {
                    throw new RuntimeException('No existe una instalación activa con ese código en la empresa indicada.');
                }

                $path = "survey-models/{$site->organization_id}/{$digest}.glb";
                if (! $disk->exists($path)) {
                    $newPath = $path;
                    if (! $disk->writeStream($path, $stream)) {
                        throw new RuntimeException('No se pudo guardar el modelo en el almacenamiento privado.');
                    }
                }

                $key = ['organization_id' => $site->organization_id, 'facility_id' => $site->id, 'version' => substr($digest, 0, 60)];
                $survey = DB::table('surveys')->where($key)->value('id');
                if (! $survey) {
                    $survey = DB::table('surveys')->insertGetId($key + [
                        'surveyed_at' => now(), 'status' => 'ready',
                    ]);
                }
                DB::table('survey_assets')->insertOrIgnore([
                    'organization_id' => $site->organization_id, 'survey_id' => $survey, 'asset_type' => 'glb', 'file_path' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $disk->delete($newPath);
            }
            $this->error($exception instanceof RuntimeException && ! $exception instanceof \PDOException
                ? $exception->getMessage() : 'No se pudo importar el modelo.');

            return self::FAILURE;
        } finally {
            fclose($stream);
        }

        $this->info('Modelo disponible para la instalación indicada.');

        return self::SUCCESS;
    }

    private function validateGlb($stream): void
    {
        $header = fread($stream, 20);
        if (strlen($header) !== 20 || substr($header, 0, 4) !== 'glTF' || substr($header, 16, 4) !== 'JSON') {
            throw new RuntimeException('El archivo no tiene un encabezado GLB válido.');
        }

        $info = unpack('Vversion/Vlength/VjsonLength', substr($header, 4, 12));
        if ($info['version'] !== 2 || $info['length'] !== fstat($stream)['size']
            || $info['jsonLength'] < 1 || $info['jsonLength'] > 16 * 1024 * 1024 || $info['jsonLength'] > $info['length'] - 20) {
            throw new RuntimeException('Se requiere un GLB 2.0 completo.');
        }

        $model = json_decode(fread($stream, $info['jsonLength']), true);
        if (empty($model['meshes'])) {
            throw new RuntimeException('El archivo no contiene una malla glTF válida.');
        }
        foreach (array_merge($model['buffers'] ?? [], $model['images'] ?? []) as $resource) {
            if (isset($resource['uri']) && ! str_starts_with($resource['uri'], 'data:')) {
                throw new RuntimeException('El GLB debe incluir sus recursos dentro del archivo.');
            }
        }
    }
}
