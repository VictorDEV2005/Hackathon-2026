<?php

namespace App\Services;

use App\Models\User;
use App\Policies\EnvironmentalPolicy;
use App\Policies\WaterPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class WaterWorkspace
{
    public const SECTIONS = ['dashboard', 'instalaciones', 'medidores', 'consumo', 'configuracion', 'reportes', 'usuarios', 'alertas', 'incidencias', 'hydromap-3d'];

    public function __construct(private EnvironmentalPolicy $access, private WaterPolicy $policy) {}

    public function context(Request $request): array
    {
        $user = $request->user();
        $membership = $this->access->membership($user, $request->session()->get('environment_organization'));
        $organization = DB::table('organizations')->where('id', $membership->organization_id)->first();
        $facilities = $this->access->facilities($user, $membership)->orderBy('name')->get()->keyBy('id');
        $facility = $request->query('installation');
        abort_if($facility !== null && (! is_string($facility) || ($facility !== 'company' && ! $facilities->has($facility))), 404);
        $month = $request->query('month', CarbonImmutable::now($organization->timezone)->format('Y-m'));
        abort_unless(is_string($month) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month), 422, 'Periodo inválido.');
        $start = CarbonImmutable::parse($month.'-01', $organization->timezone)->startOfDay();
        $comparison = $request->query('compare_period');
        abort_unless($comparison === null || (is_string($comparison) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $comparison)), 422, 'Periodo de comparación inválido.');
        $comparisonStart = $comparison === null ? $start->subMonth() : CarbonImmutable::parse($comparison.'-01', $organization->timezone)->startOfDay();
        $reportType = $request->query('report_type', 'water_summary');
        abort_unless(in_array($reportType, ['water_summary', 'environment_summary'], true), 422, 'Tipo de reporte inválido.');

        return [
            'user' => $user, 'membership' => $membership, 'organization' => $organization,
            'facilities' => $facilities, 'facility' => $facility === 'company' ? null : $facility, 'start' => $start,
            'comparisonStart' => $comparisonStart, 'reportType' => $reportType,
        ];
    }

    public function scoped(array $context, string $table, bool $selected = true): Builder
    {
        return DB::table($table)->where('organization_id', $context['organization']->id)
            ->whereIn('facility_id', $selected && $context['facility'] ? [$context['facility']] : $context['facilities']->keys());
    }

    public function members(array $context): Builder
    {
        return DB::table('organization_user')->where('organization_id', $context['organization']->id);
    }

    /** Devuelve el identificador de la lectura registrada cuando la operación es una lectura. */
    public function change(array $context, string $operation, array $input): ?int
    {
        $this->policy->write($context['membership'], $operation);
        $path = null;
        $invited = null;
        $reading = null;

        try {
            DB::transaction(function () use ($context, $operation, $input, &$path, &$invited, &$reading): void {
                $organization = $context['organization']->id;
                if (isset($input['facility'])) {
                    abort_unless($context['facilities']->has($input['facility']), 404);
                }
                if (isset($input['responsible'])) {
                    abort_unless($this->members($context)->where('user_id', $input['responsible'])->where('is_active', true)->exists(), 404);
                }
                if ($operation === 'organization') {
                    abort_unless($context['membership']->facility_scope === 'all', 403);
                    DB::table('organizations')->where('id', $organization)->update($input);
                } elseif ($operation === 'membership') {
                    $invited = $this->changeMembership($context, $input);
                } elseif ($operation === 'facility') {
                    $values = ['name' => $input['name'], 'facility_type' => $input['type'], 'location' => $input['location'] ?? null, 'responsible_user_id' => $input['responsible'] ?? null];
                    if (isset($input['id'])) {
                        abort_unless($context['facilities']->has($input['id']), 404);
                        DB::table('facilities')->where('organization_id', $organization)->where('id', $input['id'])->update($values);
                    } else {
                        abort_unless($context['membership']->facility_scope === 'all', 403);
                        DB::table('facilities')->insert($values + ['organization_id' => $organization, 'code' => (string) Str::uuid()]);
                    }
                } elseif (in_array($operation, ['area', 'meter', 'target', 'rate'], true)) {
                    $this->changeInventory($context, $operation, $input);
                } elseif ($operation === 'reading') {
                    $reading = $this->recordReading($context, $input, $path);
                }
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($invited) {
            Password::sendResetLink(['email' => $invited->email]);
        }

        return $reading;
    }

    private function changeMembership(array $context, array $input): ?User
    {
        abort_unless($context['membership']->facility_scope === 'all', 403);
        $organization = $context['organization']->id;
        DB::table('organizations')->where('id', $organization)->lockForUpdate()->first();
        $invited = null;
        if (isset($input['user'])) {
            abort_unless($this->members($context)->where('user_id', $input['user'])->exists(), 404);
            abort_if((int) $input['user'] === $context['user']->id, 422, 'Otro administrador debe modificar tu acceso.');
            $user = $input['user'];
        } else {
            $email = Str::lower($input['email']);
            $invited = User::firstOrCreate(['email' => $email], ['name' => Str::before($email, '@'), 'password' => Str::random(48)]);
            abort_if($this->members($context)->where('user_id', $invited->id)->exists(), 422, 'La persona ya pertenece a esta organización.');
            $user = $invited->id;
        }
        $assigned = $input['facilities'] ?? [];
        foreach ($assigned as $facility) {
            abort_unless($context['facilities']->has($facility), 404);
        }
        $key = ['organization_id' => $organization, 'user_id' => $user];
        DB::table('organization_user')->updateOrInsert($key, ['role' => $input['role'], 'facility_scope' => $input['scope'], 'is_active' => $input['active']]);
        DB::table('facility_user')->where($key)->delete();
        if ($input['scope'] === 'assigned' && $assigned) {
            DB::table('facility_user')->insert(array_map(fn ($id) => $key + ['facility_id' => $id], $assigned));
        }

        return $invited;
    }

    private function changeInventory(array $context, string $operation, array $input): void
    {
        $key = ['organization_id' => $context['organization']->id, 'facility_id' => $input['facility']];
        DB::table('facilities')->where('organization_id', $key['organization_id'])->where('id', $key['facility_id'])->lockForUpdate()->first();

        if ($operation === 'area') {
            DB::table('facility_areas')->insertOrIgnore($key + ['name' => $input['name']]);
        } elseif ($operation === 'meter') {
            if (isset($input['area'])) {
                abort_unless(DB::table('facility_areas')->where($key)->where('id', $input['area'])->exists(), 404);
            }
            $codes = DB::table('meters')->where($key)->where('code', $input['code']);
            abort_if($codes->when(isset($input['id']), fn (Builder $query) => $query->where('id', '<>', $input['id']))->exists(), 422, 'El identificador ya existe en esa instalación.');
            $values = ['name' => $input['name'], 'code' => $input['code'], 'unit' => $input['unit'], 'meter_type' => $input['type'],
                'capture_method' => $input['method'], 'area_id' => $input['area'] ?? null, 'is_active' => $input['active']];
            if (isset($input['id'])) {
                $meter = DB::table('meters')->where($key)->where('id', $input['id']);
                $existing = (clone $meter)->lockForUpdate()->first();
                abort_unless($existing, 404);
                abort_if(($existing->unit !== $input['unit'] || $existing->meter_type !== $input['type'])
                    && DB::table('meter_readings')->where($key)->where('meter_id', $existing->id)->exists(), 422, 'La unidad y el tipo se conservan cuando existen lecturas.');
                $meter->update($values);
            } else {
                DB::table('meters')->insert($key + $values);
            }
        } elseif ($operation === 'target') {
            DB::table('consumption_targets')->updateOrInsert($key + ['month_start' => $input['month'].'-01'], ['target_m3' => $input['value']]);
        } elseif ($operation === 'rate') {
            DB::table('water_rates')->where($key)->whereNull('effective_to')->where('effective_from', '<', $input['from'])
                ->update(['effective_to' => $input['from']]);
            $overlap = DB::table('water_rates')->where($key)
                ->where(fn (Builder $query) => $query->whereNull('effective_to')->orWhere('effective_to', '>', $input['from']))
                ->when($input['until'] ?? null, fn (Builder $query, string $end) => $query->where('effective_from', '<', $end))->exists();
            abort_if($overlap, 422, 'Ya existe una tarifa durante parte de la vigencia. Define vigencias sin solapamientos.');
            DB::table('water_rates')->insert($key + ['effective_from' => $input['from'], 'effective_to' => $input['until'] ?? null, 'currency' => $input['currency'], 'amount_per_m3' => $input['value']]);
        }
    }

    private function recordReading(array $context, array $input, ?string &$path): int
    {
        $meter = $this->scoped($context, 'meters', false)->where('id', $input['meter'])->lockForUpdate()->first();
        abort_unless($meter, 404);
        $scope = ['organization_id' => $meter->organization_id, 'facility_id' => $meter->facility_id, 'meter_id' => $meter->id];
        $at = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $input['at'], $context['organization']->timezone)->utc();
        $last = DB::table('meter_readings')->where($scope)->orderByDesc('read_at')->first();
        if (! $meter->is_active || $meter->capture_method !== 'manual' || $input['unit'] !== $meter->unit) {
            throw ValidationException::withMessages(['unit' => 'Verifica que el medidor esté activo, sea manual y use la unidad seleccionada.']);
        }
        if ($at->isFuture() || ($last && $at <= CarbonImmutable::parse($last->read_at))) {
            throw ValidationException::withMessages(['at' => 'La lectura debe ser posterior a la última y no puede quedar en el futuro.']);
        }
        $baseline = $meter->meter_type === 'cumulative' ? ($last ? ($input['baseline'] ?? null) : 'initial') : null;
        $raw = (float) $input['value'];
        $previous = $meter->meter_type === 'cumulative' ? (float) ($last->reading_value ?? 0) : 0;
        if ($baseline === null && $raw < $previous) {
            throw ValidationException::withMessages(['value' => 'La lectura es inferior a la anterior. Corrige la captura o confirma reinicio o sustitución.']);
        }
        if (isset($input['evidence'])) {
            $path = $input['evidence']->store('water/'.$meter->organization_id, 'local');
            abort_unless($path, 503, 'La evidencia no se pudo almacenar.');
        }
        $id = DB::table('meter_readings')->insertGetId($scope + [
            'read_at' => $at->toIso8601String(), 'reading_value' => $input['value'], 'recorded_by' => $context['user']->id,
            'notes' => $input['notes'] ?? null, 'evidence_path' => $path, 'is_baseline' => $baseline !== null, 'baseline_reason' => $baseline,
            'consumption_m3' => $baseline === null ? round(($raw - $previous) / ($meter->unit === 'L' ? 1000 : 1), 6) : null,
        ]);
        if (in_array($baseline, ['reset', 'replacement'], true)) {
            DB::table('alerts')->insert($scope + [
                'alert_type' => 'meter_baseline', 'rule_key' => 'baseline:'.$id, 'priority' => 'preventive', 'title' => 'Nueva línea base de medidor',
            ]);
        }

        return $id;
    }
}
