<?php

return [

    'proximity' => [
        'default_band' => 0.2,
        'label' => 'La banda de proximidad se define en cada criterio (propuesta: 20 % antes del límite).',
    ],

    'states' => [
        'within_limit' => ['label' => 'Dentro del límite', 'tone' => 'positive'],
        'near_limit' => ['label' => 'Próximo al límite', 'tone' => 'notice'],
        'outside_limit' => ['label' => 'Fuera del límite', 'tone' => 'danger'],
        'pending' => ['label' => 'Pendiente de evaluación', 'tone' => 'neutral'],
        'not_applicable' => ['label' => 'No aplica', 'tone' => 'muted'],
    ],

    'units' => ['mg/L', 'g/L', 'unidades de pH', '°C', 'NTU', 'µS/cm'],

    'parameters' => [
        'ph' => ['label' => 'pH', 'unit' => 'unidades de pH'],
        'temperature' => ['label' => 'Temperatura', 'unit' => '°C'],
        'bod' => ['label' => 'DBO₅', 'unit' => 'mg/L'],
        'cod' => ['label' => 'DQO', 'unit' => 'mg/L'],
        'fats_oils' => ['label' => 'Grasas y aceites', 'unit' => 'mg/L'],
        'tss' => ['label' => 'Sólidos suspendidos totales', 'unit' => 'mg/L'],
        'turbidity' => ['label' => 'Turbidez', 'unit' => 'NTU'],
        'conductivity' => ['label' => 'Conductividad', 'unit' => 'µS/cm'],
    ],

    'methods' => ['Análisis de laboratorio', 'Medición en campo con sonda', 'Kit de campo'],

        'facility_options' => ['Planta Querétaro' => 'Planta Querétaro', 'Hotel Bahía' => 'Hotel Bahía', 'Hospital Verde' => 'Hospital Verde'],

    'destinations' => ['Alcantarillado municipal', 'Cuerpo receptor (río)', 'Reúso en riego'],

    'points' => [
        'descarga-norte' => [
            'code' => 'DN-01',
            'name' => 'Descarga norte',
            'installation' => 'Planta Querétaro',
            'destination' => 'Alcantarillado municipal',
            'volume' => '3,120 m³',
            'last_sample' => '29 nov 2026',
            'next_sample' => '12 dic 2026',
            'out_of_criteria' => 0,
            'state' => 'near_limit',
            'parameters' => ['ph', 'temperature', 'bod', 'cod', 'fats_oils', 'tss'],
            'measurements' => [
                ['date' => '29 nov 2026', 'parameter' => 'cod', 'value' => '148', 'unit' => 'mg/L', 'source' => 'Laboratorio AquaLab', 'evidence' => 'Informe LAB-078'],
                ['date' => '29 nov 2026', 'parameter' => 'ph', 'value' => '8.7', 'unit' => 'unidades de pH', 'source' => 'Laboratorio AquaLab', 'evidence' => 'Informe LAB-078'],
                ['date' => '29 nov 2026', 'parameter' => 'fats_oils', 'value' => '9', 'unit' => 'mg/L', 'source' => 'Laboratorio AquaLab', 'evidence' => 'Informe LAB-078'],
                ['date' => '29 nov 2026', 'parameter' => 'bod', 'value' => '0.11', 'unit' => 'g/L', 'source' => 'Muestreo interno · Andrea López', 'evidence' => 'Foto de etiqueta'],
            ],
            'scheduled' => [
                ['date' => '12 dic 2026', 'laboratory' => 'Laboratorio AquaLab', 'scope' => 'DQO, DBO₅, pH y SST', 'folio' => 'LAB-081'],
            ],
        ],
        'descarga-sur' => [
            'code' => 'DS-02',
            'name' => 'Descarga sur',
            'installation' => 'Planta Querétaro',
            'destination' => 'Cuerpo receptor (río)',
            'volume' => '1,640 m³',
            'last_sample' => '27 nov 2026',
            'next_sample' => '15 dic 2026',
            'out_of_criteria' => 1,
            'state' => 'outside_limit',
            'parameters' => ['ph', 'temperature', 'cod', 'tss', 'conductivity'],
            'measurements' => [
                ['date' => '27 nov 2026', 'parameter' => 'tss', 'value' => '68', 'unit' => 'mg/L', 'source' => 'Laboratorio AquaLab', 'evidence' => 'Informe LAB-077'],
                ['date' => '27 nov 2026', 'parameter' => 'temperature', 'value' => '27', 'unit' => '°C', 'source' => 'Muestreo interno · Andrea López', 'evidence' => 'Registro de campo'],
                ['date' => '27 nov 2026', 'parameter' => 'conductivity', 'value' => '1,180', 'unit' => 'µS/cm', 'source' => 'Muestreo interno · Andrea López', 'evidence' => 'Registro de campo'],
            ],
            'scheduled' => [
                ['date' => '15 dic 2026', 'laboratory' => 'Laboratorio AquaLab', 'scope' => 'SST y DQO', 'folio' => 'LAB-082'],
            ],
        ],
        'salida-ptar-bahia' => [
            'code' => 'HB-01',
            'name' => 'Salida PTAR',
            'installation' => 'Hotel Bahía',
            'destination' => 'Reúso en riego',
            'volume' => '920 m³',
            'last_sample' => '25 nov 2026',
            'next_sample' => '9 dic 2026',
            'out_of_criteria' => 0,
            'state' => 'pending',
            'parameters' => ['ph', 'bod', 'tss', 'fats_oils', 'turbidity'],
            'measurements' => [
                ['date' => '25 nov 2026', 'parameter' => 'turbidity', 'value' => '6', 'unit' => 'NTU', 'source' => 'Muestreo interno · Andrea López', 'evidence' => 'Registro de campo'],
            ],
            'scheduled' => [
                ['date' => '9 dic 2026', 'laboratory' => 'Laboratorio HidroAnálisis', 'scope' => 'DBO₅, SST y grasas y aceites', 'folio' => 'LAB-080'],
            ],
        ],
    ],

    'summary' => [
        'volume' => '5,680 m³',
        'period' => 'Noviembre 2026',
        'next_sample' => '9 dic 2026',
        'next_sample_detail' => 'Salida PTAR · Hotel Bahía',
        'trend_title' => 'Historial de DQO · Descarga norte',
        'trend_detail' => 'Porcentaje del criterio ilustrativo (≤ 200 mg/L).',
    ],

    'cod_trend' => [
        ['label' => '20 jun', 'percent' => 52],
        ['label' => '25 jul', 'percent' => 61],
        ['label' => '29 ago', 'percent' => 58],
        ['label' => '26 sep', 'percent' => 72],
        ['label' => '31 oct', 'percent' => 69],
        ['label' => '29 nov', 'percent' => 74],
    ],

    'criteria' => [
        ['point' => 'descarga-norte', 'parameter' => 'ph', 'type' => 'range', 'min' => 6.5, 'max' => 9.0, 'unit' => 'unidades de pH', 'reference' => 'CRIT-DN-PH', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'descarga-norte', 'parameter' => 'cod', 'type' => 'max', 'max' => 200, 'unit' => 'mg/L', 'reference' => 'CRIT-DN-DQO', 'version' => 'v2', 'proximity_band' => 0.2, 'valid_from' => '1 jul 2026'],
        ['point' => 'descarga-norte', 'parameter' => 'bod', 'type' => 'max', 'max' => 150, 'unit' => 'mg/L', 'reference' => 'CRIT-DN-DBO', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'descarga-norte', 'parameter' => 'fats_oils', 'type' => 'max', 'max' => 15, 'unit' => 'mg/L', 'reference' => 'CRIT-DN-GYA', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'descarga-norte', 'parameter' => 'tss', 'type' => 'max', 'max' => 125, 'unit' => 'mg/L', 'reference' => 'CRIT-DN-SST', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'descarga-sur', 'parameter' => 'tss', 'type' => 'max', 'max' => 60, 'unit' => 'mg/L', 'reference' => 'CRIT-DS-SST', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'descarga-sur', 'parameter' => 'temperature', 'type' => 'max', 'max' => 35, 'unit' => '°C', 'reference' => 'CRIT-DS-TEMP', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'descarga-sur', 'parameter' => 'cod', 'type' => 'max', 'max' => 150, 'unit' => 'mg/L', 'reference' => 'CRIT-DS-DQO', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 ene 2026'],
        ['point' => 'salida-ptar-bahia', 'parameter' => 'tss', 'type' => 'max', 'max' => 30, 'unit' => 'mg/L', 'reference' => 'CRIT-HB-SST', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 mar 2026'],
        ['point' => 'salida-ptar-bahia', 'parameter' => 'bod', 'type' => 'max', 'max' => 30, 'unit' => 'mg/L', 'reference' => 'CRIT-HB-DBO', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '1 mar 2026'],
        ['point' => 'salida-ptar-bahia', 'parameter' => 'turbidity', 'type' => 'not_applicable', 'unit' => 'NTU', 'reference' => 'DET-HB-TURB', 'version' => 'v1', 'proximity_band' => 0.2, 'valid_from' => '2 nov 2026', 'justification' => 'No exigible para reúso en riego en esta instalación. Determinó: Responsable ambiental.'],
    ],

    'matrix' => [
        ['point' => 'descarga-norte', 'parameter' => 'cod', 'result' => '148', 'unit' => 'mg/L', 'date' => '29 nov 2026', 'criterion' => '≤ 200 mg/L', 'reference' => 'CRIT-DN-DQO · v2', 'state' => 'within_limit', 'evidence' => 'Informe LAB-078', 'note' => null],
        ['point' => 'descarga-norte', 'parameter' => 'ph', 'result' => '8.7', 'unit' => 'unidades de pH', 'date' => '29 nov 2026', 'criterion' => '6.5 a 9.0', 'reference' => 'CRIT-DN-PH · v1', 'state' => 'near_limit', 'evidence' => 'Informe LAB-078', 'note' => null],
        ['point' => 'descarga-norte', 'parameter' => 'fats_oils', 'result' => '9', 'unit' => 'mg/L', 'date' => '29 nov 2026', 'criterion' => '≤ 15 mg/L', 'reference' => 'CRIT-DN-GYA · v1', 'state' => 'within_limit', 'evidence' => 'Informe LAB-078', 'note' => null],
        ['point' => 'descarga-norte', 'parameter' => 'bod', 'result' => '0.11', 'unit' => 'g/L', 'date' => '29 nov 2026', 'criterion' => '≤ 150 mg/L', 'reference' => 'CRIT-DN-DBO · v1', 'state' => 'pending', 'evidence' => 'Foto de etiqueta', 'note' => 'Unidad incompatible con el criterio (g/L frente a mg/L). Corrige la unidad para clasificar.'],
        ['point' => 'descarga-sur', 'parameter' => 'tss', 'result' => '68', 'unit' => 'mg/L', 'date' => '27 nov 2026', 'criterion' => '≤ 60 mg/L', 'reference' => 'CRIT-DS-SST · v1', 'state' => 'outside_limit', 'evidence' => 'Informe LAB-077', 'note' => null],
        ['point' => 'descarga-sur', 'parameter' => 'temperature', 'result' => '27', 'unit' => '°C', 'date' => '27 nov 2026', 'criterion' => '≤ 35 °C', 'reference' => 'CRIT-DS-TEMP · v1', 'state' => 'within_limit', 'evidence' => 'Registro de campo', 'note' => null],
        ['point' => 'descarga-sur', 'parameter' => 'conductivity', 'result' => '1,180', 'unit' => 'µS/cm', 'date' => '27 nov 2026', 'criterion' => 'Sin criterio configurado', 'reference' => '—', 'state' => 'pending', 'evidence' => 'Registro de campo', 'note' => 'Falta un criterio aplicable para este parámetro.'],
        ['point' => 'salida-ptar-bahia', 'parameter' => 'tss', 'result' => '—', 'unit' => 'mg/L', 'date' => '25 nov 2026', 'criterion' => '≤ 30 mg/L', 'reference' => 'CRIT-HB-SST · v1', 'state' => 'pending', 'evidence' => 'Muestra en laboratorio', 'note' => 'Resultado de laboratorio aún no recibido.'],
        ['point' => 'salida-ptar-bahia', 'parameter' => 'turbidity', 'result' => '6', 'unit' => 'NTU', 'date' => '25 nov 2026', 'criterion' => 'No exigible', 'reference' => 'DET-HB-TURB · v1', 'state' => 'not_applicable', 'evidence' => 'Registro de campo', 'note' => 'Determinación explícita del responsable ambiental.'],
    ],

    'obligations' => [
        ['date' => '9 dic 2026', 'title' => 'Muestreo · Salida PTAR', 'detail' => 'Hotel Bahía · Laboratorio HidroAnálisis'],
        ['date' => '12 dic 2026', 'title' => 'Muestreo · Descarga norte', 'detail' => 'Planta Querétaro · Laboratorio AquaLab'],
        ['date' => '15 dic 2026', 'title' => 'Muestreo · Descarga sur', 'detail' => 'Planta Querétaro · Seguimiento de SST'],
        ['date' => '15 ene 2027', 'title' => 'Vence acreditación ilustrativa', 'detail' => 'Laboratorio HidroAnálisis'],
    ],

    'references' => [
        ['code' => 'NOM-001-SEMARNAT-2021', 'detail' => 'Descargas de aguas residuales en cuerpos receptores.'],
        ['code' => 'NOM-002-SEMARNAT-1996', 'detail' => 'Descargas al sistema de alcantarillado.'],
        ['code' => 'NOM-003-SEMARNAT-1997', 'detail' => 'Aguas residuales tratadas que se reúsan.'],
    ],

    'laboratories' => [
        [
            'name' => 'Laboratorio AquaLab',
            'id' => 'aqualab', 'reference' => 'Ref. ilustrativa AQ-2026-01',
            'scope' => 'pH, DBO₅, DQO, SST, grasas y aceites',
            'accreditation' => 'Vigente hasta 30 jun 2027',
            'state' => 'Acreditado',
            'tone' => 'positive',
            'documents' => ['Acreditación (demostración)', 'Alcance de análisis (demostración)'],
        ],
        [
            'name' => 'Laboratorio HidroAnálisis',
            'id' => 'hidroanalisis', 'reference' => 'Ref. ilustrativa HA-2025-07',
            'scope' => 'DBO₅, SST, grasas y aceites, coliformes',
            'accreditation' => 'Vence el 15 ene 2027',
            'state' => 'Por vencer',
            'tone' => 'notice',
            'documents' => ['Acreditación (demostración)'],
        ],
        [
            'name' => 'Laboratorio Ambiental del Bajío',
            'id' => 'bajio', 'reference' => 'Sin referencia registrada',
            'scope' => 'Por confirmar',
            'accreditation' => 'Documentación en revisión',
            'state' => 'En revisión',
            'tone' => 'neutral',
            'documents' => [],
        ],
    ],

    'studies' => [
        ['id' => 'LAB-077', 'folio' => 'LAB-077', 'title' => 'SST y temperatura', 'laboratory' => 'Laboratorio AquaLab', 'installation' => 'Planta Querétaro', 'point' => 'Descarga sur', 'date' => '27 nov 2026', 'state' => 'Recibido', 'tone' => 'positive', 'report' => 'Informe LAB-077.pdf'],
        ['id' => 'LAB-078', 'folio' => 'LAB-078', 'title' => 'DQO, pH y grasas y aceites', 'laboratory' => 'Laboratorio AquaLab', 'installation' => 'Planta Querétaro', 'point' => 'Descarga norte', 'date' => '29 nov 2026', 'state' => 'Recibido', 'tone' => 'positive', 'report' => 'Informe LAB-078.pdf'],
        ['id' => 'LAB-079', 'folio' => 'LAB-079', 'title' => 'SST', 'laboratory' => 'Laboratorio HidroAnálisis', 'installation' => 'Hotel Bahía', 'point' => 'Salida PTAR', 'date' => '25 nov 2026', 'state' => 'En análisis', 'tone' => 'notice', 'report' => null],
        ['id' => 'LAB-080', 'folio' => 'LAB-080', 'title' => 'DBO₅, SST y grasas y aceites', 'laboratory' => 'Laboratorio HidroAnálisis', 'installation' => 'Hotel Bahía', 'point' => 'Salida PTAR', 'date' => '9 dic 2026', 'state' => 'Programado', 'tone' => 'neutral', 'report' => null],
        ['id' => 'LAB-081', 'folio' => 'LAB-081', 'title' => 'DQO, DBO₅, pH y SST', 'laboratory' => 'Laboratorio AquaLab', 'installation' => 'Planta Querétaro', 'point' => 'Descarga norte', 'date' => '12 dic 2026', 'state' => 'Programado', 'tone' => 'neutral', 'report' => null],
    ],

    'history_by_installation' => [
        ['installation' => 'Planta Querétaro', 'studies' => 9, 'received' => 7, 'last' => '29 nov 2026'],
        ['installation' => 'Hotel Bahía', 'studies' => 4, 'received' => 2, 'last' => '25 nov 2026'],
        ['installation' => 'Hospital Verde', 'studies' => 0, 'received' => 0, 'last' => 'Sin estudios registrados'],
    ],

];
