<?php

return [
    [
        'name' => 'Básico',
        'price' => 2900,
        'description' => 'Controla el consumo y costo del agua por instalación.',
        'featured' => false,
        'features' => ['Instalaciones y medidores', 'Registro de lecturas', 'Consumo y costos', 'Reportes de consumo']],

    [
        'name' => 'Profesional',
        'price' => 6900,
        'description' => 'Suma el seguimiento ambiental de tus descargas.',
        'featured' => true,
        'features' => ['Todo lo del plan Básico', 'Aguas residuales', 'Cumplimiento normativo', 'Alertas e incidencias', 'Laboratorios']],

    [
        'name' => 'Empresarial',
        'price' => 14900,
        'description' => 'Incluye la digitalización 3D de tu infraestructura.',
        'featured' => false,
        'features' => ['Todo lo del plan Profesional', 'HydroMap 3D', 'Levantamientos y fotogrametría', 'Soporte prioritario']],
];
