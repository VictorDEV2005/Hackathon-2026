<?php

namespace App\Http\Controllers;

use App\Models\Meter;
use App\Models\MeterReading;
use App\Services\ConsumptionSummary;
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
        $meters = Meter::query()
            ->with(['facility', 'area', 'latestReading'])
            ->orderBy('code')
            ->get();

        $recentReadings = MeterReading::query()
            ->with('meter.facility')
            ->orderByDesc('read_at')
            ->limit(10)
            ->get();

        return view('meters.index', [
            'page' => self::PAGE,
            'meters' => $meters,
            'recentReadings' => $recentReadings,
        ]);
    }

    public function show(Meter $meter, ConsumptionSummary $summary): View
    {
        $meter->load(['facility', 'area', 'latestReading']);

        return view('meters.show', [
            'page' => self::PAGE,
            'meter' => $meter,
            'meters' => collect([$meter]),
            'daily' => $summary->forMonth($meter->latestReading?->read_at ?? $summary->referenceMonth(), $meter->id)['daily'],
            'readings' => $meter->readings()->orderByDesc('read_at')->limit(10)->get(),
        ]);
    }
}
