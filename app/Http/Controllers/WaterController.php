<?php

namespace App\Http\Controllers;

use App\Http\Requests\WaterRequest;
use App\Policies\WaterPolicy;
use App\Services\EnvironmentalFollowup;
use App\Services\OrganizationSubscription;
use App\Services\SurveyModels;
use App\Services\WaterAnalytics;
use App\Services\WaterReports;
use App\Services\WaterWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WaterController extends Controller
{
    public function __construct(
        private WaterWorkspace $workspace,
        private WaterAnalytics $analytics,
        private WaterReports $reports,
        private EnvironmentalFollowup $followup,
        private OrganizationSubscription $subscriptions,
        private SurveyModels $surveyModels,
        private WaterPolicy $waterPolicy,
    ) {}

    public function show(Request $request, array $page): View
    {
        $context = $this->workspace->context($request);
        $scoped = fn (string $table) => $this->workspace->scoped($context, $table);
        $section = $page['slug'];
        abort_unless($this->waterPolicy->canOpenSection($context['membership'], $section), 403);
        $plan = $this->subscriptions->activePlan($context['organization']->id);
        $role = $context['membership']->role;
        $members = collect();
        if (in_array($role, ['admin', 'manager', 'environmental_lead'], true) && in_array($section, ['usuarios', 'instalaciones', 'alertas', 'incidencias'], true)) {
            $members = $this->workspace->members($context)->join('users', 'users.id', '=', 'organization_user.user_id')
                ->orderBy('users.name')->get(['organization_user.*', 'users.name', 'users.email'])->keyBy('user_id');
        }
        $data = match ($section) {
            'dashboard', 'consumo' => ['summary' => $this->analytics->summary($context), 'meters' => $scoped('meters')->where('capture_method', 'manual')->where('is_active', true)->orderBy('name')->get()->keyBy('id')],
            'reportes' => ['summary' => $this->analytics->summary($context), 'reports' => DB::table('reports')
                ->where('organization_id', $context['organization']->id)->where('requested_by', $context['user']->id)
                ->whereNotNull('snapshot')->latest('id')->limit(100)->get()
                ->filter(fn ($item) => ! array_diff(json_decode($item->snapshot, true)['facility_ids'] ?? [], $context['facilities']->keys()->all()))],
            'instalaciones' => ['summary' => $this->analytics->summary($context), 'counts' => collect(['meters', 'discharge_points', 'alerts'])
                ->mapWithKeys(fn ($table) => [$table => $scoped($table)->selectRaw('facility_id, count(*) as total')->groupBy('facility_id')->pluck('total', 'facility_id')])],
            'medidores' => $this->meters($request, $scoped),
            'configuracion' => [
                'targets' => $scoped('consumption_targets')->latest('month_start')->limit(100)->get(),
                'rates' => $scoped('water_rates')->latest('effective_from')->limit(100)->get(),
                'summary' => $this->analytics->summary($context),
            ],
            'hydromap-3d' => ['surveyModel' => $plan?->includes_3d ? $this->surveyModels->latest($context) : null],
            'alertas' => ['alerts' => $scoped('alerts')
                ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->string('priority')->toString()))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
                ->when($request->filled('origin'), fn ($query) => $query->where('alert_type', $request->string('origin')->toString()))
                ->latest('detected_at')->limit(100)->get(),
                'origins' => $scoped('alerts')->distinct()->orderBy('alert_type')->pluck('alert_type')],
            'incidencias' => ['incidents' => $scoped('incidents')->latest('id')->limit(100)->get(), 'alerts' => $scoped('alerts')->latest('id')->limit(100)->get()],
            'usuarios' => ['assignments' => $role === 'admin'
                ? $this->workspace->scoped($context, 'facility_user', false)->get()->groupBy('user_id') : collect()],
        };
        if ($section === 'incidencias') {
            $data['events'] = DB::table('incident_events')->where('incident_events.organization_id', $context['organization']->id)
                ->whereIn('incident_id', $data['incidents']->pluck('id'))->join('users', 'users.id', '=', 'incident_events.actor_user_id')
                ->orderBy('incident_events.id')->get(['incident_events.*', 'users.name as actor'])->groupBy('incident_id');
        }
        if ($section === 'consumo') {
            $captureMeter = $request->query('meter');
            abort_if($captureMeter !== null && (! is_string($captureMeter) || ! $data['meters']->has($captureMeter)), 404);
            $data['captureMeter'] = $captureMeter;
            $latest = $this->latestReadings($scoped, $data['meters']);
            $data['estimates'] = $data['meters']->map(fn ($meter) => [
                'type' => $meter->meter_type, 'unit' => $meter->unit, 'previous' => $latest->get($meter->id)?->reading_value,
            ]);
        }
        $notifications = $scoped('alerts')->where('status', 'open')->latest('detected_at')->limit(5)->get();

        return view('prototype.water', $data + compact('context', 'page', 'role', 'members', 'notifications', 'plan') + ['waterPolicy' => $this->waterPolicy]);
    }

    public function store(WaterRequest $request, string $operation): RedirectResponse
    {
        $context = $this->workspace->context($request);
        $input = $request->validated();
        if ($operation === 'report') {
            $id = $this->reports->create($context, $input['format']);

            return redirect()->route('prototype.show', ['section' => 'reportes', 'installation' => $context['facility'], 'month' => $context['start']->format('Y-m'), 'report_type' => $context['reportType']])
                ->with('report', $id)->with('status', 'Reporte generado.');
        }
        if (in_array($operation, ['alert', 'incident', 'event'], true)) {
            $this->followup->change($context, $operation, $input);
        } else {
            $this->workspace->change($context, $operation, $input);
        }
        $section = match ($operation) {
            'facility' => 'instalaciones', 'meter', 'area' => 'medidores', 'reading' => 'consumo',
            'organization', 'target', 'rate' => 'configuracion', 'membership' => 'usuarios', 'alert' => 'alertas', 'incident', 'event' => 'incidencias',
        };

        return redirect()->route('prototype.show', ['section' => $section, 'installation' => $context['facility'], 'month' => $context['start']->format('Y-m')])
            ->with('status', 'Cambios guardados.');
    }

    public function report(Request $request, int $id): StreamedResponse
    {
        return $this->reports->download($this->workspace->context($request), $id);
    }

    public function evidence(Request $request, string $type, int $id): StreamedResponse
    {
        $context = $this->workspace->context($request);
        $organization = $context['organization']->id;
        $path = $type === 'reading'
            ? $this->workspace->scoped($context, 'meter_readings', false)->where('id', $id)->value('evidence_path')
            : DB::table('incident_events')->where('organization_id', $organization)->where('id', $id)
                ->whereIn('incident_id', $this->workspace->scoped($context, 'incidents', false)->select('id'))->value('evidence_path');
        abort_unless($path && str_starts_with($path, "water/{$organization}/") && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'evidencia.'.pathinfo($path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }

    private function meters(Request $request, callable $scoped): array
    {
        $meters = $scoped('meters')->orderBy('name')->get()->keyBy('id');
        $selected = $request->query('meter');
        abort_if($selected !== null && (! is_string($selected) || ! $meters->has($selected)), 404);
        $readings = $selected ? $scoped('meter_readings')->where('meter_id', $selected)->latest('read_at')->paginate(50) : null;

        return [
            'meters' => $meters, 'selectedMeter' => $meters->get($selected), 'readings' => $readings,
            'latestReadings' => $this->latestReadings($scoped, $meters),
            'areas' => $scoped('facility_areas')->orderBy('name')->get()->keyBy('id'),
            'meterAlerts' => $selected ? $scoped('alerts')->where('meter_id', $selected)->latest('detected_at')->limit(10)->get() : collect(),
        ];
    }

    private function latestReadings(callable $scoped, Collection $meters): Collection
    {
        return $scoped('meter_readings')->whereIn('meter_id', $meters->keys())
            ->selectRaw('DISTINCT ON (meter_id) meter_id, reading_value, read_at')
            ->orderBy('meter_id')->latest('read_at')->get()->keyBy('meter_id');
    }
}
