@php
    $meterFields = fn ($meter = null) => [
        ['id', '', 'hidden', $meter?->id], ['facility', 'Instalación', 'select', $meter?->facility_id ?? $context['facility'], $facilities, true],
        ['area', 'Área', 'select', $meter?->area_id, ['' => 'Sin área'] + $areas->map(fn ($area) => $facilities[$area->facility_id].' · '.$area->name)->all()],
        ['code', 'Identificador', 'text', $meter?->code, null, true], ['name', 'Nombre', 'text', $meter?->name, null, true],
        ['unit', 'Unidad', 'select', $meter?->unit ?? 'm3', ['m3' => 'm³', 'L' => 'Litros']],
        ['type', 'Tipo', 'select', $meter?->meter_type ?? 'cumulative', ['cumulative' => 'Acumulativo', 'interval' => 'Por intervalo']],
        ['method', 'Captura', 'select', $meter?->capture_method ?? 'manual', ['manual' => 'Manual', 'automatic' => 'Automática']],
        ['active', 'Estado', 'select', $meter && ! $meter->is_active ? 0 : 1, [1 => 'Activo', 0 => 'Inactivo']],
    ];
@endphp
@if ($canManage)
    <details class="panel"><summary>Registrar medidor</summary>
        @include('prototype.water-form', ['operation' => 'meter', 'fields' => $meterFields()])
    </details>
    <details class="panel"><summary>Registrar área</summary>
        @include('prototype.water-form', ['operation' => 'area', 'fields' => [
            ['facility', 'Instalación', 'select', $context['facility'], $facilities], ['name', 'Nombre del área', 'text'],
        ]])
    </details>
@endif
<section class="panel"><h2>Inventario de medidores</h2>
    <div class="environment-table-scroll"><table>
        <thead><tr>
            <th scope="col">Medidor</th><th scope="col">Instalación y área</th><th scope="col">Última lectura</th>
            <th scope="col">Actualizado</th><th scope="col">Captura</th><th scope="col">Estado</th><th scope="col">Acciones</th>
        </tr></thead>
        <tbody>
            @forelse ($meters as $meter)
                @php
                    $latest = $latestReadings->get($meter->id);
                    $unit = $meter->unit === 'm3' ? 'm³' : $meter->unit;
                @endphp
                <tr>
                    <th scope="row"><a class="text-link" href="{{ route('prototype.show', ['section' => 'medidores', 'meter' => $meter->id, ...$filters]) }}">{{ $meter->code }} · {{ $meter->name }}</a></th>
                    <td>{{ $facilities[$meter->facility_id] }} · {{ $areas->get($meter->area_id)?->name ?? 'Sin área' }}</td>
                    <td>{{ $latest ? $latest->reading_value.' '.$unit : 'Sin lecturas' }}</td>
                    <td>{{ $latest ? \Carbon\CarbonImmutable::parse($latest->read_at)->setTimezone($context['organization']->timezone)->format('d/m/Y H:i') : '—' }}</td>
                    <td>{{ $meter->capture_method === 'manual' ? 'Manual' : 'Automática' }}</td>
                    <td><span class="status-pill {{ $meter->is_active ? 'positive' : 'neutral' }}">{{ $meter->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                    <td>
                        @if ($meter->is_active && $meter->capture_method === 'manual' && in_array($role, ['admin', 'manager', 'operator'], true))
                            <a class="text-link" href="{{ route('prototype.show', ['section' => 'consumo', 'installation' => $meter->facility_id, 'month' => $filters['month'], 'meter' => $meter->id]) }}#capturar-lectura">Registrar lectura</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Sin medidores en este alcance.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</section>
@if ($selectedMeter)
    @if ($canManage)
        <details class="panel"><summary>Editar {{ $selectedMeter->name }}</summary>
            @include('prototype.water-form', ['operation' => 'meter', 'fields' => $meterFields($selectedMeter)])
        </details>
    @endif
    <section class="panel"><h2>Historial · {{ $selectedMeter->name }}</h2>
        <form method="get" action="{{ route('prototype.show', 'medidores') }}">
            <input type="hidden" name="meter" value="{{ $selectedMeter->id }}">
            <input type="hidden" name="installation" value="{{ $context['facility'] }}">
            <input type="hidden" name="month" value="{{ $filters['month'] }}">
            <label>Desde <input type="date" name="from" value="{{ $historyRange['from'] }}"></label>
            <label>Hasta <input type="date" name="to" value="{{ $historyRange['to'] }}"></label>
            <button class="button">Filtrar</button>
            @if ($historyRange['from'] || $historyRange['to'])
                <a class="text-link" href="{{ route('prototype.show', ['section' => 'medidores', 'meter' => $selectedMeter->id, ...$filters]) }}">Quitar filtro</a>
            @endif
        </form>
        <p>Última lectura {{ $readings->onFirstPage() ? ($readings->first()?->reading_value ?? 'sin datos') : 'en la primera página' }} {{ $selectedMeter->unit }}</p>
        <div class="environment-table-scroll"><table>
            <thead><tr><th>Fecha y hora</th><th>Lectura</th><th>Consumo (m³)</th><th>Observaciones</th><th>Evidencia</th></tr></thead>
            <tbody>
                @foreach ($readings as $reading)
                    <tr><td>{{ \Carbon\CarbonImmutable::parse($reading->read_at)->setTimezone($context['organization']->timezone)->format('d/m/Y H:i') }}</td>
                        <td>{{ $reading->reading_value }} {{ $selectedMeter->unit }}</td><td>{{ $reading->consumption_m3 ?? 'Línea base' }}</td>
                        <td>{{ $reading->notes }}</td><td>@if ($reading->evidence_path)<a class="text-link" href="{{ route('water.evidence', ['reading', $reading->id]) }}">Descargar</a>@endif</td></tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $readings->withQueryString()->links() }}
    </section>
    <section class="panel"><h2>Consumo de las lecturas mostradas</h2>
        @include('prototype.consumption-chart', [
            'chartLabel' => 'Consumo del medidor',
            'rows' => $readings->getCollection()->whereNotNull('consumption_m3')->reverse()->map(fn ($reading) => [
                'label' => \Carbon\CarbonImmutable::parse($reading->read_at)->setTimezone($context['organization']->timezone)->format('d/m H:i'),
                'current' => $reading->consumption_m3,
            ])->values(),
            'series' => ['current' => 'Consumo'],
        ])
    </section>
    <section class="panel"><h2>Alertas del medidor</h2>
        @forelse ($meterAlerts as $item) <p>{{ $item->title }} · {{ $alertStatuses[$item->status] }}</p>
        @empty <p>Sin alertas.</p>
        @endforelse
    </section>
@endif
