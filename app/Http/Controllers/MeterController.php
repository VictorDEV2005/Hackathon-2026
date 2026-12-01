<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeterRequest;
use App\Models\Facility;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Services\ConsumptionSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MeterController extends Controller
{
    private const PAGE = [
        'slug' => 'medidores',
        'title' => 'Medidores',
        'category' => 'Gestión hídrica',
        'historical' => true,
        'description' => 'Revisa el estado y el historial de los medidores.',
    ];

    public function index(): View
    {
        $meters = Meter::query()->visible()
            ->with(['facility', 'area', 'latestReading'])
            ->orderBy('code')
            ->get();

        $recentReadings = MeterReading::query()->visible()
            ->with('meter.facility')
            ->orderByDesc('read_at')
            ->limit(10)
            ->get();

        return view('meters.index', [
            'page' => self::PAGE,
            'meters' => $meters,
            'dialogOptions' => Meter::dialogOptions($meters),
            'recentReadings' => $recentReadings,
        ]);
    }

    public function show(Meter $meter, ConsumptionSummary $summary): View
    {
        $meter->load(['facility', 'area', 'latestReading']);

        return view('meters.show', [
            'page' => self::PAGE,
            'meter' => $meter,
            'dialogOptions' => Meter::dialogOptions(collect([$meter])),
            'daily' => $summary->forMonth($meter->latestReading?->read_at ?? $summary->referenceMonth(), $meter->id)['daily'],
            'readings' => $meter->readings()->orderByDesc('read_at')->limit(10)->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Meter(['status' => Meter::STATUS_ACTIVE]));
    }

    public function store(MeterRequest $request): RedirectResponse
    {
        $facility = Facility::query()->visible()->findOrFail($request->validated('facility_id'));

        $meter = Meter::create([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'facility_id' => $facility->id,
            'facility_area_id' => $this->resolveAreaId($request, $facility),
            'status' => $request->validated('status'),
        ]);

        return redirect()->route('meters.show', $meter)->with('status', "Medidor {$meter->code} creado.");
    }

    public function edit(Meter $meter): View
    {
        return $this->form($meter);
    }

    public function update(MeterRequest $request, Meter $meter): RedirectResponse
    {
        $meter->update([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'facility_area_id' => $this->resolveAreaId($request, $meter->facility),
            'status' => $request->validated('status'),
        ]);

        return redirect()->route('meters.show', $meter)->with('status', "Medidor {$meter->code} actualizado.");
    }

    private function resolveAreaId(MeterRequest $request, Facility $facility): ?int
    {
        $newArea = trim((string) $request->validated('new_area'));

        return $newArea !== ''
            ? $facility->areas()->firstOrCreate(['name' => $newArea])->id
            : $request->validated('facility_area_id');
    }

    private function form(Meter $meter): View
    {
        return view('meters.form', [
            'page' => self::PAGE,
            'meter' => $meter,
            'facilities' => Facility::query()->visible()->with('areas')->orderBy('name')->get(),
        ]);
    }
}
