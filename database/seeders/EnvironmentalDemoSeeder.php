<?php

namespace Database\Seeders;

use App\Models\DischargePoint;
use App\Models\DischargeSample;
use App\Models\EvaluationCriterion;
use App\Models\Laboratory;
use App\Services\EnvironmentalEvaluator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EnvironmentalDemoSeeder extends Seeder
{
    public function run(EnvironmentalEvaluator $evaluator): void
    {
        $facilities = DB::table('facilities')->orderBy('id')->get(['id', 'organization_id', 'name']);

        if ($facilities->isEmpty()) {
            $this->command?->warn('No hay instalaciones en la base de datos. Registra instalaciones antes de cargar este seeder.');

            return;
        }

        $organizationId = $facilities->first()->organization_id;

        if (DischargePoint::query()->where('organization_id', $organizationId)->exists()) {
            $this->command?->info('La organización ya tiene puntos de descarga. No se cargaron datos de demostración.');

            return;
        }

        $plant = $facilities->first();
        $second = $facilities->where('organization_id', $organizationId)->skip(1)->first() ?? $plant;
        $today = now()->startOfDay();

        DB::transaction(function () use ($organizationId, $plant, $second, $today, $evaluator) {
            $aqualab = Laboratory::create([
                'organization_id' => $organizationId,
                'name' => 'Laboratorio AquaLab',
                'accreditation_reference' => 'Ref. ilustrativa AQ-2026-01',
                'accreditation_scope' => 'pH, DBO₅, DQO, SST, grasas y aceites',
                'accreditation_until' => $today->copy()->addMonths(7),
            ]);

            $hidro = Laboratory::create([
                'organization_id' => $organizationId,
                'name' => 'Laboratorio HidroAnálisis',
                'accreditation_reference' => 'Ref. ilustrativa HA-2025-07',
                'accreditation_scope' => 'DBO₅, SST, grasas y aceites, coliformes',
                'accreditation_until' => $today->copy()->addDays(45),
            ]);

            $points = [
                'north' => DischargePoint::create([
                    'organization_id' => $organizationId,
                    'facility_id' => $plant->id,
                    'code' => 'DN-01',
                    'name' => 'Descarga norte',
                    'destination' => 'Alcantarillado municipal',
                    'parameters' => ['ph', 'temperature', 'bod', 'cod', 'fats_oils', 'tss'],
                    'reported_volume_m3' => 3120,
                ]),
                'south' => DischargePoint::create([
                    'organization_id' => $organizationId,
                    'facility_id' => $plant->id,
                    'code' => 'DS-02',
                    'name' => 'Descarga sur',
                    'destination' => 'Cuerpo receptor (río)',
                    'parameters' => ['ph', 'temperature', 'cod', 'tss', 'conductivity'],
                    'reported_volume_m3' => 1640,
                ]),
                'ptar' => DischargePoint::create([
                    'organization_id' => $organizationId,
                    'facility_id' => $second->id,
                    'code' => 'HB-01',
                    'name' => 'Salida PTAR',
                    'destination' => 'Reúso en riego',
                    'parameters' => ['ph', 'bod', 'tss', 'fats_oils', 'turbidity'],
                    'reported_volume_m3' => 920,
                ]),
            ];

            $criteria = [];
            foreach ([
                ['north', 'ph', 'unidades de pH', 6.5, 9.0, 'CRIT-DN-PH'],
                ['north', 'cod', 'mg/L', null, 200, 'CRIT-DN-DQO'],
                ['north', 'bod', 'mg/L', null, 150, 'CRIT-DN-DBO'],
                ['north', 'fats_oils', 'mg/L', null, 15, 'CRIT-DN-GYA'],
                ['north', 'tss', 'mg/L', null, 125, 'CRIT-DN-SST'],
                ['south', 'tss', 'mg/L', null, 60, 'CRIT-DS-SST'],
                ['south', 'temperature', '°C', null, 35, 'CRIT-DS-TEMP'],
                ['south', 'cod', 'mg/L', null, 150, 'CRIT-DS-DQO'],
                ['ptar', 'tss', 'mg/L', null, 30, 'CRIT-HB-SST'],
                ['ptar', 'bod', 'mg/L', null, 30, 'CRIT-HB-DBO'],
                ['ptar', 'turbidity', 'NTU', null, null, 'DET-HB-TURB'],
            ] as [$point, $parameter, $unit, $lower, $upper, $reference]) {
                $criteria["{$point}.{$parameter}"] = EvaluationCriterion::create([
                    'organization_id' => $organizationId,
                    'facility_id' => $points[$point]->facility_id,
                    'discharge_point_id' => $points[$point]->id,
                    'parameter_code' => $parameter,
                    'unit' => $unit,
                    'reference' => $reference,
                    'version' => 'v1',
                    'effective_from' => $today->copy()->subYear(),
                    'lower_limit' => $lower,
                    'upper_limit' => $upper,
                    'not_applicable' => $lower === null && $upper === null,
                    'is_illustrative' => true,
                    'proximity_band' => 0.2,
                ]);
            }

            $sample = fn (string $point, ?Laboratory $lab, int $daysAgo, ?string $evidence, ?string $source = null) => DischargeSample::create([
                'organization_id' => $organizationId,
                'facility_id' => $points[$point]->facility_id,
                'discharge_point_id' => $points[$point]->id,
                'laboratory_id' => $lab?->id,
                'sampled_at' => $today->copy()->subDays($daysAgo)->setTime(9, 0),
                'evidence_path' => $evidence,
                'analysis_requested' => $lab ? 'Análisis de rutina' : null,
                'source_name' => $source,
            ]);

            $result = function (DischargeSample $sample, string $point, string $parameter, float $value, string $unit, ?string $method = 'Análisis de laboratorio') use ($criteria, $points, $evaluator) {
                $criterion = $criteria["{$point}.{$parameter}"] ?? null;
                $matches = $criterion && $criterion->unit === $unit;

                $sample->results()->create([
                    'organization_id' => $sample->organization_id,
                    'facility_id' => $sample->facility_id,
                    'discharge_point_id' => $points[$point]->id,
                    'criterion_id' => $matches ? $criterion->id : null,
                    'parameter_code' => $parameter,
                    'unit' => $unit,
                    'measured_value' => $value,
                    'analysis_method' => $method,
                    'evaluation_status' => $matches
                        ? $evaluator->evaluate($value, $criterion->lower_limit, $criterion->upper_limit, $criterion->proximity_band, $criterion->not_applicable)
                        : 'pending',
                ]);
            };

            foreach ([150 => 104, 120 => 122, 90 => 116, 60 => 144, 30 => 138] as $daysAgo => $value) {
                $result($sample('north', $aqualab, $daysAgo, "informes/laboratorio/demo-dqo-{$daysAgo}.pdf"), 'north', 'cod', $value, 'mg/L');
            }

            $north = $sample('north', $aqualab, 1, 'informes/laboratorio/demo-LAB-norte.pdf');
            $result($north, 'north', 'cod', 148, 'mg/L');
            $result($north, 'north', 'ph', 8.7, 'unidades de pH');
            $result($north, 'north', 'fats_oils', 9, 'mg/L');

            $northField = $sample('north', null, 1, null, 'Muestreo interno');
            $result($northField, 'north', 'bod', 0.11, 'g/L', 'Kit de campo');

            $south = $sample('south', $aqualab, 3, 'informes/laboratorio/demo-LAB-sur.pdf');
            $result($south, 'south', 'tss', 68, 'mg/L');

            $southField = $sample('south', null, 3, null, 'Muestreo interno');
            $result($southField, 'south', 'temperature', 27, '°C', 'Medición en campo con sonda');
            $result($southField, 'south', 'conductivity', 1180, 'µS/cm', 'Medición en campo con sonda');

            $ptarField = $sample('ptar', null, 5, null, 'Muestreo interno');
            $result($ptarField, 'ptar', 'turbidity', 6, 'NTU', 'Medición en campo con sonda');

            $sample('ptar', $hidro, 5, null)->update(['analysis_requested' => 'Sólidos suspendidos totales']);

            foreach ([['ptar', $hidro, 9, 'DBO₅, SST y grasas y aceites'], ['north', $aqualab, 12, 'DQO, DBO₅, pH y SST'], ['south', $aqualab, 15, 'SST y DQO']] as [$point, $lab, $days, $scope]) {
                DischargeSample::create([
                    'organization_id' => $organizationId,
                    'facility_id' => $points[$point]->facility_id,
                    'discharge_point_id' => $points[$point]->id,
                    'laboratory_id' => $lab->id,
                    'scheduled_at' => $today->copy()->addDays($days)->setTime(9, 0),
                    'analysis_requested' => $scope,
                ]);
            }
        });

        $this->command?->info('Datos ambientales de demostración cargados.');
    }
}
