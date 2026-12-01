@extends('layouts.hydromap')

@section('title', $page['title'])

@section('content')
    @php
        $section = $page['slug'];
        $filters = ['installation' => $context['facility'], 'month' => $context['start']->format('Y-m')];
        $facilities = $context['facilities']->pluck('name', 'id')->all();
        $people = ['' => 'Sin asignar'] + $members->where('is_active', true)->pluck('name', 'user_id')->all();
        $canManage = in_array($role, ['admin', 'manager'], true);
        $canFollow = in_array($role, ['admin', 'manager', 'environmental_lead'], true);
        $priorities = ['info' => 'Informativa', 'preventive' => 'Preventiva', 'high' => 'Alta', 'critical' => 'Crítica'];
        $alertStatuses = ['open' => 'Abierta', 'reviewed' => 'Revisada', 'closed' => 'Cerrada'];
        $incidentStatuses = ['pending' => 'Pendiente', 'investigating' => 'En investigación', 'in_progress' => 'En atención', 'resolved' => 'Resuelta', 'closed' => 'Cerrada'];
        $roles = ['admin' => 'Administrador', 'manager' => 'Gerente', 'environmental_lead' => 'Responsable ambiental', 'operator' => 'Operador', 'maintenance' => 'Mantenimiento', 'auditor' => 'Auditor'];
    @endphp
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p><h1>{{ $page['title'] }}</h1>
            <p class="intro">{{ $page['description'] }}</p>
        </div>
        @if ($section === 'dashboard' && in_array($role, ['admin', 'manager', 'operator'], true))
            <a class="button button-primary" href="{{ route('prototype.show', ['section' => 'consumo', ...$filters]) }}#capturar-lectura">Capturar lectura</a>
        @endif
    </div>
    <div class="environment-workspace">
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

        @if (isset($registered))
            @include('prototype.water-reading')
        @else

        @if ($section === 'reportes')
            <section class="panel"><h2>Tipo de reporte</h2>
                <a class="text-link" href="{{ route('prototype.show', ['section' => 'reportes', ...$filters, 'report_type' => 'water_summary']) }}">Consumo, costos y metas</a> ·
                <a class="text-link" href="{{ route('prototype.show', ['section' => 'reportes', ...$filters, 'report_type' => 'environment_summary']) }}">Seguimiento ambiental</a>
            </section>
        @endif
        @if (in_array($section, ['dashboard', 'consumo'], true) || ($section === 'reportes' && $context['reportType'] === 'water_summary'))
            @include('prototype.water-summary')
        @endif

        @if ($section === 'dashboard' || ($section === 'reportes' && $context['reportType'] === 'environment_summary'))
            <section class="panel"><h2>Seguimiento ambiental</h2>
                @php($environment = $summary['environment'])
                <p>Volumen descargado {{ $environment['volume'] === null ? 'sin datos' : number_format($environment['volume'], 2).' m³' }}</p>
                <p>Mediciones dentro del límite {{ $environment['within'] === null ? 'sin datos' : number_format($environment['within'], 1).' %' }}</p>
                <p>{{ $environment['alerts'] }} alertas abiertas · {{ $environment['incidents'] }} incidencias activas</p>
                @foreach ($environment['sampling'] as [$siteName, $scheduledDate])
                    <p>Próximo muestreo · {{ $siteName }} · {{ $scheduledDate }}</p>
                @endforeach
            </section>
        @endif
        @if ($section === 'dashboard')
            @include('prototype.water-comparison')
        @elseif ($section === 'consumo')
            @if (in_array($role, ['admin', 'manager', 'operator'], true))
                <section class="panel" id="capturar-lectura" data-reading-estimates="{{ json_encode($estimates, JSON_THROW_ON_ERROR) }}">
                    <h2>Capturar lectura manual</h2>
                    @include('prototype.water-form', ['operation' => 'reading', 'fields' => [
                        ['meter', 'Medidor', 'select', $captureMeter, ['' => 'Elige un medidor'] + $meters->map(fn ($meter) => $facilities[$meter->facility_id].' · '.$meter->name.' ('.$meter->unit.')')->all(), true],
                        ['at', 'Fecha y hora local', 'datetime-local', null, null, true], ['value', 'Valor', 'decimal', null, null, true],
                        ['unit', 'Unidad', 'select', 'm3', ['m3' => 'm³', 'L' => 'Litros'], true],
                        ['baseline', 'Motivo de nueva línea base', 'select', '', ['' => 'Lectura normal', 'reset' => 'Reinicio', 'replacement' => 'Sustitución']],
                        ['evidence', 'Fotografía', 'file'], ['notes', 'Observaciones', 'textarea'],
                    ]])
                    <p role="status" data-reading-estimate>Selecciona un medidor para consultar la lectura anterior.</p>
                </section>
            @endif
        @elseif ($section === 'instalaciones')
            <details class="panel"><summary>Catálogo en tabla</summary>
                <div class="environment-table-scroll"><table>
                    <thead><tr><th>Instalación</th><th>Consumo (m³)</th><th>Medidores</th><th>Descargas</th><th>Alertas</th></tr></thead>
                    <tbody>
                        @foreach ($summary['facilities'] as $entry)
                            <tr><td>{{ $entry['name'] }}</td><td>{{ $entry['consumption'] }}</td>
                                @foreach ($counts as $values) <td>{{ $values[$entry['id']] ?? 0 }}</td> @endforeach</tr>
                        @endforeach
                    </tbody>
                </table></div>
            </details>
            @if ($canManage && $context['membership']->facility_scope === 'all')
                <details class="panel"><summary>Registrar instalación</summary>
                    @include('prototype.water-form', ['operation' => 'facility', 'fields' => [
                        ['name', 'Nombre', 'text'], ['type', 'Tipo', 'text'], ['location', 'Ubicación', 'text'], ['responsible', 'Responsable', 'select', '', $people],
                    ]])
                </details>
            @endif
            @foreach ($context['facilities']->when($context['facility'], fn ($items, $id) => $items->only([$id])) as $site)
                <section class="panel">
                    <h2>{{ $site->name }}</h2>
                    <p>{{ $site->facility_type }} · {{ $site->location ?? 'Sin ubicación' }}</p>
                    <p>{{ $counts['meters'][$site->id] ?? 0 }} medidores · {{ $counts['discharge_points'][$site->id] ?? 0 }} descargas · {{ $counts['alerts'][$site->id] ?? 0 }} alertas</p>
                    <p>{{ number_format(collect($summary['facilities'])->firstWhere('id', $site->id)['consumption'] ?? 0, 2) }} m³ en el periodo</p>
                    <a class="text-link" href="{{ route('prototype.show', ['section' => 'medidores', 'installation' => $site->id, 'month' => $filters['month']]) }}">Ver medidores</a>
                    @if ($canManage)
                        <details><summary>Editar instalación</summary>
                            @include('prototype.water-form', ['operation' => 'facility', 'fields' => [
                                ['id', '', 'hidden', $site->id], ['name', 'Nombre', 'text', $site->name], ['type', 'Tipo', 'text', $site->facility_type],
                                ['location', 'Ubicación', 'text', $site->location], ['responsible', 'Responsable', 'select', $site->responsible_user_id, $people],
                            ]])
                        </details>
                    @endif
                </section>
            @endforeach
        @elseif ($section === 'medidores')
            @include('prototype.water-meters')
        @elseif ($section === 'configuracion')
            @include('prototype.water-settings')
        @elseif ($section === 'hydromap-3d')
            @if ($surveyModel ?? null)
                @include('prototype.survey-viewer')
            @else
                <section class="panel">
                    @if ($plan?->includes_3d)
                        <h2>HidroMap 3D incluido</h2>
                        <p>Sin modelos registrados para las instalaciones de este alcance.</p>
                    @else
                        <h2>HidroMap 3D requiere Plan 2</h2>
                        <p>{{ $plan?->name ?? 'Sin suscripción vigente registrada' }}</p>
                    @endif
                    @if ($waterPolicy->canOpenSection($context['membership'], 'configuracion'))
                        <a class="text-link" href="{{ route('prototype.show', 'configuracion') }}">Consultar plan</a>
                    @endif
                </section>
            @endif
        @elseif ($section === 'reportes')
            <section class="panel"><h2>Exportar resumen del periodo</h2>
                @include('prototype.water-form', ['operation' => 'report', 'filters' => $filters + ['report_type' => $context['reportType']], 'submit' => 'Generar reporte', 'fields' => [
                    ['format', 'Formato', 'select', 'csv', ['csv' => 'CSV', 'pdf' => 'PDF', 'xlsx' => 'Excel']],
                ]])
            </section>
            <section class="panel"><h2>Historial de reportes</h2>
                @forelse ($reports as $item)
                    <p><a class="text-link" href="{{ route('water.report', $item->id) }}">{{ $item->report_type === 'environment_summary' ? 'Ambiental' : 'Consumo' }} · {{ strtoupper($item->format) }} · {{ substr($item->period_start, 0, 7) }}</a></p>
                @empty <p>Aún no tienes reportes.</p>
                @endforelse
            </section>
        @elseif ($section === 'usuarios')
            @include('prototype.water-members')
        @elseif (in_array($section, ['alertas', 'incidencias'], true))
            @include('prototype.water-followup')
        @endif
        @endif
    </div>
@endsection
