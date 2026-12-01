<?php

namespace App\Services;

use App\Models\User;
use App\Policies\EnvironmentalPolicy;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class EnvironmentalWorkspace
{
    public const UNITS = [
        'pH' => 'adimensional',
        'Temperatura' => '°C',
        'Grasas y aceites' => 'mg/L',
    ];

    private const STATUSES = [
        'pending' => ['Pendiente de evaluación', 'neutral'],
        'not_applicable' => ['No aplica', 'neutral'],
        'within_limit' => ['Dentro del límite', 'positive'],
        'near_limit' => ['Próximo al límite', 'notice'],
        'outside_limit' => ['Fuera del límite', 'outside'],
    ];

    public function __construct(private EnvironmentalPolicy $policy) {}

    public function latestQualityMeasurements(int $organization, Collection $facilities): Collection
    {
        return DB::table('sample_results')
            ->join('discharge_samples as samples', function ($join): void {
                $join->on('samples.id', '=', 'sample_results.sample_id')
                    ->on('samples.organization_id', '=', 'sample_results.organization_id');
            })
            ->where('sample_results.organization_id', $organization)
            ->whereIn('sample_results.facility_id', $facilities)
            ->whereIn('sample_results.parameter_code', array_keys(self::UNITS))
            ->whereNotNull('samples.sampled_at')
            ->selectRaw('DISTINCT ON (sample_results.parameter_code) sample_results.parameter_code, sample_results.facility_id,
                sample_results.measured_value, sample_results.unit, samples.sampled_at')
            ->orderBy('sample_results.parameter_code')->orderByDesc('samples.sampled_at')->orderByDesc('sample_results.id')
            ->get()->keyBy('parameter_code');
    }

    public function read(User $user, object $membership): array
    {
        $facilities = $this->policy->facilities($user, $membership)->orderBy('name')->pluck('name', 'id');
        $organization = $membership->organization_id;
        $points = $this->records('discharge_points', $organization)->whereIn('facility_id', $facilities->keys());
        $ids = (clone $points)->select('id');
        $samples = $this->records('discharge_samples', $organization)->whereIn('discharge_point_id', clone $ids)->get()->keyBy('id');
        $criteria = $this->records('evaluation_criteria', $organization)->whereIn('discharge_point_id', clone $ids)->get()->keyBy('id');

        return [
            'installations' => $facilities,
            'units' => self::UNITS,
            'points' => $points->orderBy('name')->get()->map(fn ($row) => [
                'id' => (string) $row->id, 'installation' => (string) $row->facility_id,
                'name' => $row->name, 'destination' => $row->destination,
                'volume' => $row->reported_volume_m3 ?? '', 'parameters' => json_decode($row->parameters, true),
            ]),
            'sampling' => $samples->filter(fn ($row) => $row->scheduled_at && ! $row->sampled_at && ! $row->analysis_requested)->values()->map(fn ($row) => [
                'point' => (string) $row->discharge_point_id, 'date' => $this->date($row->scheduled_at),
            ]),
            'criteria' => $criteria->values()->map(fn ($row) => $this->criterionData($row)),
            'measurements' => $this->records('sample_results', $organization)->whereIn('sample_id', $samples->keys())->get()->map(function ($row) use ($samples, $criteria) {
                $sample = $samples[$row->sample_id];
                [$label, $tone] = self::STATUSES[$row->evaluation_status];

                return [
                    'point' => (string) $row->discharge_point_id, 'date' => $this->date($sample->sampled_at ?? $sample->scheduled_at),
                    'parameter' => $row->parameter_code, 'value' => $row->measured_value, 'unit' => $row->unit,
                    'method' => $row->analysis_method, 'source' => $sample->source_name, 'notes' => $sample->notes,
                    'evidence' => $this->fileLink('sample', $sample->id, $sample->evidence_path),
                    'evaluation' => [
                        'code' => $row->evaluation_status, 'label' => $label, 'tone' => $tone,
                        'criterion' => isset($criteria[$row->criterion_id]) ? $this->criterionData($criteria[$row->criterion_id]) : null,
                    ],
                ];
            }),
            'laboratories' => $this->records('laboratories', $organization)->orderBy('name')->get()->map(fn ($row) => [
                'id' => (string) $row->id, 'name' => $row->name, 'accreditation' => $row->accreditation_reference,
                'scope' => $row->accreditation_scope, 'until' => $row->accreditation_until,
                'certificate' => $this->fileLink('laboratory', $row->id, $row->certificate_path),
            ]),
            'studies' => $samples->filter(fn ($row) => $row->analysis_requested)->values()->map(fn ($row) => [
                'id' => (string) $row->id, 'point' => (string) $row->discharge_point_id, 'laboratory' => (string) $row->laboratory_id,
                'date' => $this->date($row->scheduled_at), 'analysis' => $row->analysis_requested,
                'report' => $this->fileLink('sample', $row->id, $row->evidence_path),
            ]),
        ];
    }

    public function write(User $user, object $membership, string $operation, array $input): void
    {
        $this->policy->write($membership, $operation);
        $organization = $membership->organization_id;
        $facilities = $this->policy->facilities($user, $membership)->select('id');
        $newPath = $oldPath = null;

        try {
            DB::transaction(function () use ($organization, $facilities, $operation, $input, &$newPath, &$oldPath): void {
                $store = function (string $field) use ($input, $organization, &$newPath): ?string {
                    if (! isset($input[$field])) {
                        return null;
                    }

                    /** @var UploadedFile $file */
                    $file = $input[$field];
                    $newPath = $file->store('environment/'.$organization, 'local');
                    abort_unless($newPath, 503, 'El archivo no se pudo almacenar.');

                    return $newPath;
                };

                if ($operation === 'laboratory') {
                    DB::table('laboratories')->insert([
                        'organization_id' => $organization, 'name' => $input['name'],
                        'accreditation_reference' => $input['accreditation'], 'accreditation_until' => $input['until'],
                        'accreditation_scope' => $input['scope'], 'certificate_path' => $store('certificate'),
                    ]);

                    return;
                }

                $points = $this->records('discharge_points', $organization)->whereIn('facility_id', clone $facilities);
                if ($operation === 'point') {
                    $values = [
                        'name' => $input['name'], 'destination' => $input['destination'],
                        'reported_volume_m3' => $input['volume'], 'parameters' => json_encode($input['parameters'], JSON_THROW_ON_ERROR),
                    ];
                    if (isset($input['id'])) {
                        abort_unless($points->where('id', $input['id'])->update($values), 404);
                    } else {
                        abort_unless((clone $facilities)->where('id', $input['installation'])->exists(), 404);
                        DB::table('discharge_points')->insert($values + [
                            'organization_id' => $organization, 'facility_id' => $input['installation'], 'code' => (string) Str::uuid(),
                        ]);
                    }

                    return;
                }

                if ($operation === 'report') {
                    $study = $this->records('discharge_samples', $organization)->whereIn('facility_id', $facilities)
                        ->whereNotNull('analysis_requested')->where('id', $input['study']);
                    $existing = (clone $study)->lockForUpdate()->first();
                    abort_unless($existing, 404);
                    $oldPath = $existing->evidence_path;
                    $study->update(['evidence_path' => $store('report')]);

                    return;
                }

                $point = $points->where('id', $input['point'])->lockForUpdate()->first();
                abort_unless($point, 404);
                $scope = ['organization_id' => $organization, 'facility_id' => $point->facility_id, 'discharge_point_id' => $point->id];

                if (isset($input['parameter']) && ! in_array($input['parameter'], json_decode($point->parameters, true), true)) {
                    $this->invalid('parameter', 'El parámetro no está configurado para este punto.');
                }

                match ($operation) {
                    'criterion' => $this->addCriterion($scope, $input),
                    'measurement' => $this->addMeasurement($scope, $input, $store),
                    'sampling', 'study' => $this->schedule($scope, $input),
                };
            });
        } catch (Throwable $error) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $error;
        }
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }
    }

    public function evidence(User $user, object $membership, string $type, int $id): string
    {
        $organization = $membership->organization_id;
        $path = match ($type) {
            'laboratory' => $this->records('laboratories', $organization)->where('id', $id)->value('certificate_path'),
            'sample' => $this->records('discharge_samples', $organization)->where('id', $id)
                ->whereIn('facility_id', $this->policy->facilities($user, $membership)->select('id'))->value('evidence_path'),
        };
        abort_unless($path && str_starts_with($path, "environment/{$organization}/") && Storage::disk('local')->exists($path), 404);

        return $path;
    }

    private function records(string $table, int $organization): Builder
    {
        return DB::table($table)->where('organization_id', $organization);
    }

    private function date(string $timestamp): string
    {
        return (new \DateTimeImmutable($timestamp))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d');
    }

    private function criterionData(object $row): array
    {
        return [
            'point' => (string) $row->discharge_point_id, 'parameter' => $row->parameter_code, 'unit' => $row->unit,
            'from' => $row->effective_from, 'until' => $row->effective_to,
            'min' => $row->lower_limit ?? '', 'max' => $row->upper_limit ?? '',
            'band' => $row->proximity_band, 'exempt' => $row->not_applicable,
            'reference' => $row->reference.' · '.$row->version,
        ];
    }

    private function fileLink(string $type, int $id, ?string $path): ?string
    {
        return $path ? route('environment.evidence', [$type, $id]) : null;
    }

    private function schedule(array $scope, array $input): void
    {
        if (isset($input['laboratory'])) {
            abort_unless($this->records('laboratories', $scope['organization_id'])->where('id', $input['laboratory'])->exists(), 404);
        }
        DB::table('discharge_samples')->insert($scope + [
            'scheduled_at' => $input['date'].' 00:00:00+00',
            'laboratory_id' => $input['laboratory'] ?? null, 'analysis_requested' => $input['analysis'] ?? null,
        ]);
    }

    private function addMeasurement(array $scope, array $input, callable $store): void
    {
        $parameter = $input['parameter'];
        if ($input['unit'] !== self::UNITS[$parameter]) {
            $this->invalid('unit', "Unidad incompatible. {$parameter} requiere ".self::UNITS[$parameter].'.');
        }
        $sample = DB::table('discharge_samples')->insertGetId($scope + [
            'sampled_at' => $input['date'].' 00:00:00+00', 'source_name' => $input['source'],
            'reported_volume_m3' => $input['volume'] ?? null,
            'notes' => $input['notes'] ?? null, 'evidence_path' => $store('evidence'),
        ]);
        $criterion = DB::table('evaluation_criteria')->where($scope)->where('parameter_code', $parameter)
            ->where('unit', $input['unit'])->where('effective_from', '<=', $input['date'])
            ->where(fn (Builder $query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $input['date']))
            ->orderByDesc('effective_from')->orderByDesc('id')->first();

        DB::table('sample_results')->insert($scope + [
            'sample_id' => $sample, 'criterion_id' => $criterion?->id, 'parameter_code' => $parameter,
            'unit' => $input['unit'], 'measured_value' => $input['value'], 'analysis_method' => $input['method'],
            'evaluation_status' => $criterion ? $this->classify($input['value'], $criterion) : 'pending',
        ]);
    }

    private function addCriterion(array $scope, array $input): void
    {
        $exempt = isset($input['exempt']);
        $min = $exempt ? null : ($input['min'] ?? null);
        $max = $exempt ? null : ($input['max'] ?? null);
        if (! $exempt && $min === null && $max === null) {
            $this->invalid('min', 'Indica al menos un límite o determina que el criterio no aplica.');
        }
        if ($min !== null && $max !== null && $this->scaled($min) > $this->scaled($max)) {
            $this->invalid('min', 'El límite inferior debe ser menor o igual al superior.');
        }
        $key = $scope + ['parameter_code' => $input['parameter'], 'unit' => self::UNITS[$input['parameter']]];
        $existing = DB::table('evaluation_criteria')->where($key);
        if ((clone $existing)->where('version', $input['version'])->exists()) {
            $this->invalid('version', 'Esa versión ya existe para el punto y parámetro.');
        }
        if ($existing->where(fn (Builder $query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $input['from']))
            ->when($input['until'] ?? null, fn (Builder $query, string $end) => $query->where('effective_from', '<=', $end))->exists()) {
            $this->invalid('from', 'Ya existe un criterio para ese punto y parámetro durante parte de la vigencia.');
        }

        $id = DB::table('evaluation_criteria')->insertGetId($key + [
            'reference' => $input['reference'], 'version' => $input['version'], 'effective_from' => $input['from'],
            'effective_to' => $input['until'] ?? null, 'lower_limit' => $min, 'upper_limit' => $max,
            'proximity_band' => $input['band'], 'not_applicable' => $exempt,
        ]);
        $criterion = DB::table('evaluation_criteria')->where('id', $id)->first();
        $samples = DB::table('discharge_samples')->where($scope)->where('sampled_at', '>=', $input['from'].' 00:00:00+00')
            ->when($input['until'] ?? null, fn (Builder $query, string $end) => $query->where('sampled_at', '<', (new \DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d').' 00:00:00+00'));

        DB::table('sample_results')->where($key)->whereNull('criterion_id')->where('evaluation_status', 'pending')
            ->whereIn('sample_id', $samples->select('id'))->chunkById(200, function ($rows) use ($criterion, $key): void {
                foreach ($rows as $row) {
                    DB::table('sample_results')->where($key)->where('id', $row->id)->update([
                        'criterion_id' => $criterion->id, 'evaluation_status' => $this->classify($row->measured_value, $criterion),
                    ]);
                }
            });
    }

    private function classify(string $value, object $criterion): string
    {
        if ($criterion->not_applicable) {
            return 'not_applicable';
        }

        $scaled = $this->scaled($value);
        $distance = min(
            $criterion->lower_limit === null ? PHP_INT_MAX : $scaled - $this->scaled($criterion->lower_limit),
            $criterion->upper_limit === null ? PHP_INT_MAX : $this->scaled($criterion->upper_limit) - $scaled,
        );

        return $distance < 0 ? 'outside_limit' : ($distance <= $this->scaled($criterion->proximity_band) ? 'near_limit' : 'within_limit');
    }

    private function scaled(string $number): int
    {
        [$whole, $fraction] = array_pad(explode('.', ltrim($number, '+-'), 2), 2, '');

        return (str_starts_with($number, '-') ? -1 : 1) * ((int) $whole * 1000000 + (int) str_pad($fraction, 6, '0'));
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
