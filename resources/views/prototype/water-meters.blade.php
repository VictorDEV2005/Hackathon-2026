@php
    $zone = $context['organization']->timezone;
    $local = fn ($value, $format = 'd/m/Y H:i') => \Carbon\CarbonImmutable::parse($value)->setTimezone($zone)->format($format);
    $canCapture = in_array($role, ['admin', 'manager', 'operator'], true);
    $meterFields = fn ($meter = null) => [
        ['id', '', 'hidden', $meter?->id], ['facility', 'Instalación', 'select', $meter?->facility_id ?? $context['facility'], $facilities, true],
        ['area', 'Área', 'select', $meter?->area_id, ['' => 'Sin área'] + $areas->map(fn ($area) => $facilities[$area->facility_id].' · '.$area->name)->all()],
        ['code', 'Identificador', 'text', $meter?->code, null, true], ['name', 'Nombre', 'text', $meter?->name, null, true],
        ['unit', 'Unidad', 'select', $meter?->unit ?? 'm3', ['m3' => 'm³', 'L' => 'Litros']],
        ['type', 'Tipo', 'select', $meter?->meter_type ?? 'cumulative', ['cumulative' => 'Acumulativo', 'interval' => 'Por intervalo']],
        ['method', 'Captura', 'select', $meter?->capture_method ?? 'manual', ['manual' => 'Manual', 'automatic' => 'Automática']],
        ['active', 'Estado', 'select', $meter && ! $meter->is_active ? 0 : 1, [1 => 'Activo', 0 => 'Inactivo']],
    ];
    $isStale = fn ($latest) => ! $latest || \Carbon\CarbonImmutable::parse($latest->read_at)->lt(now()->subDays(7));
    $summaryCards = [
        ['Medidores', $meters->count(), 'en este alcance'],
        ['Activos', $meters->where('is_active', true)->count(), 'reciben lecturas'],
        ['Captura manual', $meters->where('capture_method', 'manual')->count(), 'requieren operador'],
        ['Sin lectura reciente', $meters->filter(fn ($meter) => $meter->is_active && $isStale($latestReadings->get($meter->id)))->count(), 'más de 7 días'],
    ];
@endphp

<section class="panel" aria-labelledby="meter-quality-title">
    <div class="panel-heading">
        <h2 id="meter-quality-title">Calidad del agua</h2>
        @if ($canCapture)
            <a class="text-link" href="{{ route('prototype.show', ['section' => 'aguas-residuales', 'installation' => $context['facility'], 'capture' => 'quality']) }}#registrar-medicion">Registrar medición de calidad</a>
        @endif
    </div>
    <div class="metric-grid water-metrics">
        @foreach ($qualityUnits as $parameter => $unit)
            @php
                $quality = $qualityMeasurements->get($parameter);
            @endphp
            <article class="metric-card">
                <p>{{ $parameter }} · {{ $unit }}</p>
                <strong>{{ $quality ? number_format((float) $quality->measured_value, 2) : 'Sin datos' }}</strong>
                @if ($quality)
                    <span class="meter-detail">{{ $facilities[$quality->facility_id] }} · {{ $local($quality->sampled_at, 'd/m/Y') }}</span>
                @endif
            </article>
        @endforeach
    </div>
</section>

<section class="metric-grid meter-summary" aria-label="Resumen de medidores">
    @foreach ($summaryCards as [$label, $value, $detail])
        <article class="metric-card">
            <p>{{ $label }}</p>
            <strong>{{ $value }}</strong>
            <span class="meter-detail">{{ $detail }}</span>
        </article>
    @endforeach
</section>

@if ($canManage)
    <div class="meter-actions">
        <details class="panel meter-form-panel"><summary>＋ Registrar medidor</summary>
            @include('prototype.water-form', ['operation' => 'meter', 'fields' => $meterFields()])
        </details>
        <details class="panel meter-form-panel"><summary>＋ Registrar área</summary>
            @include('prototype.water-form', ['operation' => 'area', 'fields' => [
                ['facility', 'Instalación', 'select', $context['facility'], $facilities, true], ['name', 'Nombre del área', 'text', null, null, true],
            ]])
        </details>
    </div>
@endif

<section class="panel meter-inventory" aria-labelledby="meter-inventory-title">
    <div class="panel-heading">
        <div>
            <h2 id="meter-inventory-title">Inventario de medidores</h2>
            <p>Selecciona un medidor para ver su historial y consumo.</p>
        </div>
    </div>
    <div class="environment-table-scroll"><table class="meter-table">
        <thead><tr>
            <th scope="col">Medidor</th><th scope="col">Instalación y área</th><th scope="col">Última lectura</th>
            <th scope="col">Captura</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th>
        </tr></thead>
        <tbody>
            @forelse ($meters as $meter)
                @php
                    $latest = $latestReadings->get($meter->id);
                    $unit = $meter->unit === 'm3' ? 'm³' : $meter->unit;
                    $isSelected = $selectedMeter && $selectedMeter->id === $meter->id;
                @endphp
                <tr @class(['is-selected' => $isSelected])>
                    <th scope="row">
                        <a class="meter-name" href="{{ route('prototype.show', ['section' => 'medidores', 'meter' => $meter->id, ...$filters]) }}#historial-medidor" @if ($isSelected) aria-current="true" @endif>
                            <span class="meter-code">{{ $meter->code }}</span>
                            <span>{{ $meter->name }}</span>
                        </a>
                    </th>
                    <td><span class="meter-stack"><strong>{{ $facilities[$meter->facility_id] }}</strong><small>{{ $areas->get($meter->area_id)?->name ?? 'Sin área' }}</small></span></td>
                    <td>
                        @if ($latest)
                            <span class="meter-stack"><strong>{{ number_format((float) $latest->reading_value, 2) }} {{ $unit }}</strong><small>{{ $local($latest->read_at) }}</small></span>
                        @else
                            <span class="meter-muted">Sin lecturas</span>
                        @endif
                    </td>
                    <td>{{ $meter->capture_method === 'manual' ? 'Manual' : 'Automática' }}</td>
                    <td>
                        @if (! $meter->is_active)
                            <span class="status-pill neutral">Inactivo</span>
                        @elseif ($isStale($latest))
                            <span class="status-pill notice">Sin lectura reciente</span>
                        @else
                            <span class="status-pill positive">Activo</span>
                        @endif
                    </td>
                    <td class="meter-row-actions">
                        @if ($meter->is_active && $meter->capture_method === 'manual' && $canCapture)
                            <a class="button button-primary" href="{{ route('prototype.show', ['section' => 'consumo', 'installation' => $meter->facility_id, 'month' => $filters['month'], 'meter' => $meter->id]) }}#capturar-lectura">Registrar lectura</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="meter-empty">Aún no hay medidores en este alcance.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</section>

@if ($selectedMeter)
    @php
        $selectedLatest = $latestReadings->get($selectedMeter->id);
        $selectedUnit = $selectedMeter->unit === 'm3' ? 'm³' : $selectedMeter->unit;
        $shown = $readings->getCollection();
        $shownConsumption = $shown->whereNotNull('consumption_m3')->sum('consumption_m3');
    @endphp
    <section class="panel meter-detail-card" id="historial-medidor" aria-labelledby="meter-detail-title">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">{{ $facilities[$selectedMeter->facility_id] }} · {{ $areas->get($selectedMeter->area_id)?->name ?? 'Sin área' }}</p>
                <h2 id="meter-detail-title">{{ $selectedMeter->code }} · {{ $selectedMeter->name }}</h2>
            </div>
            @if ($selectedMeter->is_active && $selectedMeter->capture_method === 'manual' && $canCapture)
                <a class="button button-primary" href="{{ route('prototype.show', ['section' => 'consumo', 'installation' => $selectedMeter->facility_id, 'month' => $filters['month'], 'meter' => $selectedMeter->id]) }}#capturar-lectura">Registrar lectura</a>
            @endif
        </div>
        <dl class="meter-facts">
            <div><dt>Última lectura</dt><dd>{{ $selectedLatest ? number_format((float) $selectedLatest->reading_value, 2).' '.$selectedUnit : 'Sin datos' }}</dd></div>
            <div><dt>Actualizado</dt><dd>{{ $selectedLatest ? $local($selectedLatest->read_at) : '—' }}</dd></div>
            <div><dt>Tipo</dt><dd>{{ $selectedMeter->meter_type === 'cumulative' ? 'Acumulativo' : 'Por intervalo' }}</dd></div>
            <div><dt>Captura</dt><dd>{{ $selectedMeter->capture_method === 'manual' ? 'Manual' : 'Automática' }}</dd></div>
            <div><dt>Consumo de las lecturas mostradas</dt><dd>{{ number_format((float) $shownConsumption, 2) }} m³</dd></div>
        </dl>
        @if ($canManage)
            <details class="meter-edit"><summary>Editar medidor</summary>
                @include('prototype.water-form', ['operation' => 'meter', 'fields' => $meterFields($selectedMeter)])
            </details>
        @endif
    </section>

    <div class="meter-detail-grid">
        <section class="panel" aria-labelledby="meter-history-title">
            <h2 id="meter-history-title">Historial de lecturas</h2>
            <form method="get" action="{{ route('prototype.show', 'medidores') }}" class="meter-filter">
                <input type="hidden" name="meter" value="{{ $selectedMeter->id }}">
                <input type="hidden" name="installation" value="{{ $context['facility'] }}">
                <input type="hidden" name="month" value="{{ $filters['month'] }}">
                <label>Desde <input type="date" name="from" value="{{ $historyRange['from'] }}"></label>
                <label>Hasta <input type="date" name="to" value="{{ $historyRange['to'] }}"></label>
                <span class="meter-filter-actions">
                    <button class="button">Filtrar</button>
                    @if ($historyRange['from'] || $historyRange['to'])
                        <a class="text-link" href="{{ route('prototype.show', ['section' => 'medidores', 'meter' => $selectedMeter->id, ...$filters]) }}#historial-medidor">Quitar filtro</a>
                    @endif
                </span>
            </form>
            <div class="environment-table-scroll"><table class="meter-table meter-history">
                <thead><tr><th scope="col">Fecha y hora</th><th scope="col" class="num">Lectura</th><th scope="col" class="num">Consumo (m³)</th><th scope="col">Observaciones</th><th scope="col"><span class="sr-only">Evidencia</span></th></tr></thead>
                <tbody>
                    @forelse ($readings as $reading)
                        <tr>
                            <td>{{ $local($reading->read_at) }}</td>
                            <td class="num">{{ number_format((float) $reading->reading_value, 2) }} {{ $selectedUnit }}</td>
                            <td class="num">
                                @if ($reading->is_baseline) <span class="status-pill neutral">Línea base</span>
                                @else {{ number_format((float) $reading->consumption_m3, 2) }} @endif
                            </td>
                            <td>{{ $reading->notes ?: '—' }}</td>
                            <td>@if ($reading->evidence_path)<a class="text-link" href="{{ route('water.evidence', ['reading', $reading->id]) }}">Evidencia</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="meter-empty">No hay lecturas en este rango.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $readings->withQueryString()->links() }}
        </section>

        <div class="meter-side">
            <section class="panel"><h2>Consumo de las lecturas mostradas</h2>
                @include('prototype.consumption-chart', [
                    'chartLabel' => 'Consumo del medidor',
                    'rows' => $readings->getCollection()->whereNotNull('consumption_m3')->reverse()->map(fn ($reading) => [
                        'label' => $local($reading->read_at, 'd/m H:i'),
                        'current' => $reading->consumption_m3,
                    ])->values(),
                    'series' => ['current' => 'Consumo'],
                ])
            </section>
            <section class="panel"><h2>Alertas del medidor</h2>
                @forelse ($meterAlerts as $item) <p class="meter-alert">{{ $item->title }} <span class="status-pill notice">{{ $alertStatuses[$item->status] }}</span></p>
                @empty <p class="meter-muted">Sin alertas.</p>
                @endforelse
            </section>
        </div>
    </div>
@endif
