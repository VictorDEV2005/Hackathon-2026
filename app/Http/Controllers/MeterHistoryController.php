<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeterHistoryRequest;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Support\Format;
use Illuminate\View\View;

class MeterHistoryController extends Controller
{
    private const PER_PAGE = 15;

    public function index(MeterHistoryRequest $request): View
    {
        $filters = $request->validated();
        $meters = Meter::query()->visible()->orderBy('code')->get(['id', 'code', 'name']);

        $readings = MeterReading::query()->visible()
            ->with('meter.facility')
            ->when($filters['meter'] ?? null, fn ($query, $code) => $query->whereIn(
                'meter_id', $meters->where('code', $code)->pluck('id'),
            ))
            // Las fechas del filtro son días en la zona de presentación.
            ->when($filters['from'] ?? null, fn ($query, $day) => $query->where('read_at', '>=', Format::toUtc($day.' 00:00:00')))
            ->when($filters['to'] ?? null, fn ($query, $day) => $query->where('read_at', '<=', Format::toUtc($day.' 23:59:59')))
            ->orderByDesc('read_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('meters.history', [
            'page' => ['slug' => 'medidores', 'title' => 'Medidores', 'category' => 'Gestión hídrica', 'historical' => true],
            'readings' => $readings,
            'meters' => $meters,
            'filters' => $filters,
        ]);
    }
}
