<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ConfigurationController extends Controller
{
    public function show(): View
    {
        // Datos ficticios. Una tarifa null significa "sin tarifa aplicable".
        $rows = [
            ['installation' => 'Planta Querétaro', 'consumption' => 65.0, 'rate' => 20.0],
            ['installation' => 'Hotel Bahía', 'consumption' => 2910.0, 'rate' => 20.0],
            ['installation' => 'Hospital Verde', 'consumption' => 1670.0, 'rate' => null],
        ];

        $costs = array_map(fn (array $row) => $row + [
            // RF-08: sin tarifa aplicable, el costo es "no disponible" (null), nunca 0.
            'cost' => $row['rate'] === null ? null : round($row['consumption'] * $row['rate'], 2),
        ], $rows);

        return view('configuration.show', [
            'page' => [
                'slug' => 'configuracion',
                'title' => 'Configuración',
                'category' => 'Administración',
                'historical' => false,
                'description' => 'Gestiona metas, tarifas, parámetros y preferencias.',
            ],
            'preferences' => [
                ['section' => 'Información empresarial', 'value' => config('hydromap.company')],
                ['section' => 'Metas de consumo', 'value' => '11,700 m³ · Noviembre'],
                ['section' => 'Tarifas y costos', 'value' => '$20.00 MXN/m³ · Valor ficticio'],
                ['section' => 'Parámetros y límites', 'value' => 'Criterios por punto de descarga'],
                ['section' => 'Frecuencia de muestreo', 'value' => 'Calendario por instalación'],
                ['section' => 'Notificaciones y seguridad', 'value' => 'Preferencias por usuario'],
                ['section' => 'Integraciones y plan', 'value' => 'Gestión hídrica · HydroMap 3D opcional'],
            ],
            'targets' => [
                ['scope' => 'Toda la empresa', 'period' => 'Noviembre 2026', 'target' => '11,700 m³'],
                ['scope' => 'Planta Querétaro', 'period' => 'Noviembre 2026', 'target' => '4,500 m³'],
            ],
            'rates' => [
                ['scope' => 'Toda la empresa', 'price' => '$20.00', 'currency' => 'MXN', 'from' => '01 nov 2026', 'to' => 'Sin fin', 'status' => 'Vigente', 'tone' => 'positive'],
                ['scope' => 'Toda la empresa', 'price' => '$18.00', 'currency' => 'MXN', 'from' => '01 ene 2026', 'to' => '31 oct 2026', 'status' => 'Vencida', 'tone' => 'neutral'],
                ['scope' => 'Hospital Verde', 'price' => 'Sin tarifa', 'currency' => 'MXN', 'from' => '-', 'to' => '-', 'status' => 'Falta configurar', 'tone' => 'notice'],
            ],
            'costs' => $costs,
        ]);
    }
}
