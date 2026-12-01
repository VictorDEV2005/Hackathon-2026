<?php

namespace App\Http\Controllers;

use App\Models\Meter;
use App\Models\MeterReading;
use App\Services\ConsumptionSummary;
use Illuminate\View\View;

class ConsumptionController extends Controller
{
    private const PAGE = [
        'slug' => 'consumo',
        'title' => 'Consumo de agua',
        'category' => 'Gestión hídrica',
        'historical' => true,
        'description' => 'Seguimiento de consumos, metas y lecturas por instalación.',
    ];

    public function index(ConsumptionSummary $summary): View
    {
        return $this->render($summary, 'Consumo de agua', 'Todas las instalaciones · '.$summary->referenceMonth()->translatedFormat('F Y'));
    }

    public function reading(MeterReading $reading, ConsumptionSummary $summary): View
    {
        $reading->load('meter.facility');

        return $this->render(
            $summary,
            'Lectura registrada',
            $reading->meter->facility->name.' · '.$reading->meter->code.' · '.$reading->read_at->translatedFormat('d M Y'),
            $reading,
        );
    }

    private function render(ConsumptionSummary $summary, string $heading, string $subtitle, ?MeterReading $reading = null): View
    {
        return view('consumption.show', [
            'page' => self::PAGE,
            'heading' => $heading,
            'subtitle' => $subtitle,
            'reading' => $reading,
            'summary' => $summary->forMonth($reading?->read_at ?? $summary->referenceMonth()),
            'readings' => MeterReading::with('meter.facility')->orderByDesc('read_at')->limit(10)->get(),
            'meters' => Meter::with(['facility', 'area', 'latestReading'])->orderBy('code')->get(),
        ]);
    }
}
