<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ReservoirController extends Controller
{
    private const DEMO_RESERVOIRS = [
        'valle-del-roble' => ['name' => 'Presa Valle del Roble', 'region' => 'Querétaro', 'area' => 248, 'status' => 'Observación', 'level' => 'watch', 'survey' => '18 nov 2026'],
        'san-isidro' => ['name' => 'Presa San Isidro', 'region' => 'Guanajuato', 'area' => 184, 'status' => 'Normal', 'level' => 'normal', 'survey' => '16 nov 2026'],
        'la-canada' => ['name' => 'Presa La Cañada', 'region' => 'Hidalgo', 'area' => 316, 'status' => 'Crítico', 'level' => 'critical', 'survey' => '14 nov 2026'],
    ];

    public function index(): View
    {
        return view('reservoirs.index', ['reservoirs' => self::DEMO_RESERVOIRS]);
    }

    public function show(string $reservoir): View
    {
        abort_unless(isset(self::DEMO_RESERVOIRS[$reservoir]), 404);

        return view('reservoirs.show', ['reservoir' => self::DEMO_RESERVOIRS[$reservoir]]);
    }
}
