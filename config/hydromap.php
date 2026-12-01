<?php

return [
    'company' => 'AquaCorp México',
    'installations' => [
        'company' => 'Toda la empresa',
        'planta-queretaro' => 'Planta Querétaro',
        'hotel-bahia' => 'Hotel Bahía',
        'hospital-verde' => 'Hospital Verde',
    ],
    'periods' => [
        'current-month' => 'Este mes · Nov 2026',
        'previous-month' => 'Mes anterior · Oct 2026',
        'current-quarter' => 'Este trimestre · T4 2026',
        'current-year' => 'Este año · 2026',
    ],
    // Zona en la que se capturan y muestran las fechas. La BD conserva UTC.
    'timezone' => env('HYDROMAP_TIMEZONE', 'America/Mexico_City'),
    // Valores de demostración. Pasarán a la configuración persistida (metas y tarifas).
    'rate_per_m3' => 20.0,
    'monthly_target_m3' => 13500.0,
    'navigation' => [
        [
            'label' => 'General',
            'items' => [
                ['label' => 'Dashboard', 'slug' => 'dashboard'],
                ['label' => 'Instalaciones', 'slug' => 'instalaciones'],
            ],
        ],
        [
            'label' => 'Gestión hídrica',
            'items' => [
                ['label' => 'Consumo de agua', 'slug' => 'consumo'],
                ['label' => 'Medidores', 'slug' => 'medidores'],
                ['label' => 'Aguas residuales', 'slug' => 'aguas-residuales'],
            ],
        ],
        [
            'label' => 'Gestión ambiental',
            'items' => [
                ['label' => 'Cumplimiento normativo', 'slug' => 'cumplimiento'],
                ['label' => 'Alertas', 'slug' => 'alertas'],
                ['label' => 'Incidencias', 'slug' => 'incidencias'],
            ],
        ],
        [
            'label' => 'Análisis y documentación',
            'items' => [
                ['label' => 'Reportes', 'slug' => 'reportes'],
                ['label' => 'Laboratorios', 'slug' => 'laboratorios'],
            ],
        ],
        [
            'label' => 'Servicios avanzados',
            'items' => [
                ['label' => 'HydroMap 3D', 'slug' => 'hydromap-3d'],
            ],
        ],
        [
            'label' => 'Administración',
            'items' => [
                ['label' => 'Usuarios y roles', 'slug' => 'usuarios'],
                ['label' => 'Configuración', 'slug' => 'configuracion'],
            ],
        ],
    ],
];
