@php
    $env = app(\App\Services\EnvironmentalData::class)->all();
    $demo = $env['source'] === 'demo';
    $points = $env['points'];
    $trend = $env['cod_trend'];
    $chartX = fn ($i) => 70 + $i * (490 / max(count($trend) - 1, 1));
    $chartY = fn ($percent) => 170 - min($percent, 120) * 1.4;
    $polyline = collect($trend)->map(fn ($p, $i) => round($chartX($i), 1) . ',' . round($chartY($p['percent']), 1))->implode(' ');
    $outside = collect($points)->sum('out_of_criteria');
    $outsideDetail = collect($points)->where('out_of_criteria', '>', 0)->map(fn ($p) => $p['name'])->implode(', ');
@endphp

@include('prototype.sections.partials.flash')

<div class="env-toolbar">
    <a class="env-button secondary" href="{{ route('prototype.show', 'cumplimiento') }}">Ver matriz de evaluación</a>
    <button class="env-button secondary" type="button" data-dialog-open="dialog-registrar-punto">Registrar punto</button>
    <button class="env-button" type="button" data-dialog-open="dialog-registrar-medicion" @disabled(empty($points))>Registrar medición</button>
</div>

<section class="metric-grid" aria-label="Resumen de descargas">
    <article class="metric-card">
        <p>Volumen descargado</p>
        <strong>{{ $env['summary']['volume'] }}</strong>
        <span class="metric-detail">{{ $env['summary']['period'] }} · {{ count($points) }} puntos</span>
    </article>
    <article class="metric-card">
        <p>Puntos registrados</p>
        <strong>{{ count($points) }}</strong>
        <span class="metric-detail">{{ collect($points)->pluck('installation')->unique()->count() }} instalaciones</span>
    </article>
    <article class="metric-card">
        <p>Resultados fuera de criterio</p>
        <strong>{{ $outside }}</strong>
        <span class="metric-detail {{ $outside > 0 ? 'notice' : 'positive' }}">{{ $outside > 0 ? $outsideDetail : 'Sin resultados fuera de criterio' }}</span>
    </article>
    <article class="metric-card">
        <p>Próximo análisis programado</p>
        <strong>{{ $env['summary']['next_sample'] }}</strong>
        <span class="metric-detail">{{ $env['summary']['next_sample_detail'] }}</span>
    </article>
</section>

<section class="panel env-section" aria-labelledby="puntos-title">
    <div class="panel-heading">
        <div>
            <h2 id="puntos-title">Puntos de descarga</h2>
            <p>Selecciona un punto para ver sus mediciones registradas y muestreos programados.</p>
        </div>
    </div>
    <div class="env-table-wrap">
        <table class="env-table">
            <thead>
                <tr>
                    <th scope="col">Punto</th>
                    <th scope="col">Instalación</th>
                    <th scope="col">Destino</th>
                    <th scope="col">Volumen</th>
                    <th scope="col">Último muestreo</th>
                    <th scope="col">Próximo análisis</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($points as $id => $point)
                    <tr>
                        <th scope="row"><strong>{{ $point['code'] }}</strong> · {{ $point['name'] }}</th>
                        <td>{{ $point['installation'] }}</td>
                        <td>{{ $point['destination'] }}</td>
                        <td>{{ $point['volume'] }}</td>
                        <td>{{ $point['last_sample'] }}</td>
                        <td>{{ $point['next_sample'] }}</td>
                        <td>@include('prototype.sections.partials.state', ['state' => $point['state']])</td>
                        <td><button class="env-link-button" type="button" data-dialog-open="dialog-punto-{{ $id }}">Ver ficha</button></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="env-empty">Aún no hay puntos de descarga. Registra el primero.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="env-two-columns">
    <section class="panel env-section" aria-labelledby="dqo-title">
        <div class="panel-heading">
            <div>
                <h2 id="dqo-title">{{ $env['summary']['trend_title'] }}</h2>
                <p>{{ $env['summary']['trend_detail'] }} La franja marca la banda de proximidad.</p>
            </div>
        </div>
        @if (count($trend) > 1)
            <svg class="env-chart" viewBox="0 0 600 200" role="img" aria-label="{{ $env['summary']['trend_title'] }}: de {{ $trend[0]['percent'] }} % a {{ end($trend)['percent'] }} % del criterio.">
                <rect x="48" y="{{ $chartY(100) }}" width="540" height="{{ $chartY(80) - $chartY(100) }}" class="env-chart-band"></rect>
                @foreach ([25, 50, 75, 100] as $tick)
                    <line x1="48" x2="588" y1="{{ $chartY($tick) }}" y2="{{ $chartY($tick) }}" class="{{ $tick === 100 ? 'env-chart-limit' : 'env-chart-grid' }}"></line>
                    <text x="40" y="{{ $chartY($tick) + 4 }}" text-anchor="end" class="env-chart-label">{{ $tick }} %</text>
                @endforeach
                <polyline points="{{ $polyline }}" class="env-chart-line"></polyline>
                @foreach ($trend as $i => $sample)
                    <circle cx="{{ $chartX($i) }}" cy="{{ $chartY($sample['percent']) }}" r="4" class="env-chart-dot"></circle>
                    <text x="{{ $chartX($i) }}" y="194" text-anchor="middle" class="env-chart-label">{{ $sample['label'] }}</text>
                @endforeach
            </svg>
        @else
            <p class="env-empty">Se necesitan al menos dos resultados de DQO evaluados para mostrar la tendencia.</p>
        @endif
    </section>

    <section class="panel env-section" aria-labelledby="parametros-title">
        <div class="panel-heading">
            <div>
                <h2 id="parametros-title">Parámetros según el punto</h2>
                <p>El formulario de medición ofrece solo los parámetros configurados.</p>
            </div>
        </div>
        @foreach ($points as $point)
            <div class="env-parameter-group">
                <strong>{{ $point['code'] }} · {{ $point['name'] }}</strong>
                <div class="env-chips">
                    @foreach ($point['parameters'] as $key)
                        <span class="env-chip">{{ $env['parameters'][$key]['label'] ?? $key }}</span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>
</div>

@foreach ($points as $id => $point)
    <dialog class="env-dialog" id="dialog-punto-{{ $id }}" aria-labelledby="punto-{{ $id }}-title">
        <div class="env-dialog-heading">
            <div>
                <p class="eyebrow">{{ $point['installation'] }} · {{ $point['code'] }}</p>
                <h2 id="punto-{{ $id }}-title">{{ $point['name'] }}</h2>
                <p>Destino: {{ $point['destination'] }} · Volumen reportado: {{ $point['volume'] }}</p>
            </div>
            <button class="icon-button" type="button" aria-label="Cerrar" data-dialog-close>✕</button>
        </div>

        <h3 class="env-subtitle">Mediciones registradas</h3>
        @if (count($point['measurements']))
            <div class="env-table-wrap">
                <table class="env-table">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Parámetro</th>
                            <th scope="col">Resultado</th>
                            <th scope="col">Fuente</th>
                            <th scope="col">Evidencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($point['measurements'] as $measurement)
                            <tr>
                                <td>{{ $measurement['date'] }}</td>
                                <td>{{ $env['parameters'][$measurement['parameter']]['label'] ?? $measurement['parameter'] }}</td>
                                <td>{{ $measurement['value'] }} {{ $measurement['unit'] }}</td>
                                <td>{{ $measurement['source'] }}</td>
                                <td>{{ $measurement['evidence'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="env-empty">Sin mediciones registradas.</p>
        @endif

        <h3 class="env-subtitle">Muestreos programados</h3>
        <ul class="env-list">
            @forelse ($point['scheduled'] as $scheduled)
                <li>
                    <span class="status-pill neutral">Programado</span>
                    <span><strong>{{ $scheduled['date'] }}</strong> · {{ $scheduled['scope'] }} · {{ $scheduled['laboratory'] }} ({{ $scheduled['folio'] }})</span>
                </li>
            @empty
                <li><span class="env-muted">Sin muestreos programados.</span></li>
            @endforelse
        </ul>

        <div class="env-dialog-actions">
            <a class="env-button secondary" href="{{ route('prototype.show', 'cumplimiento') }}">Ver evaluación</a>
            <button class="env-button" type="button" data-dialog-open="dialog-registrar-medicion" data-preselect-point="{{ $id }}">Registrar medición en este punto</button>
        </div>
    </dialog>
@endforeach

<dialog class="env-dialog" id="dialog-registrar-punto" aria-labelledby="registrar-punto-title">
    <form class="env-form" method="POST" action="{{ route('environmental.points.store') }}"
        @if ($demo) data-demo-form="Punto simulado: conecta la base de datos para guardarlo." @endif>
        @csrf
        <div class="env-dialog-heading">
            <div>
                <h2 id="registrar-punto-title">Registrar punto de descarga</h2>
                <p>Los parámetros elegidos aparecerán al registrar mediciones.</p>
            </div>
            <button class="icon-button" type="button" aria-label="Cerrar" data-dialog-close>✕</button>
        </div>
        <div class="env-form-grid">
            <label class="env-field">
                <span>Instalación</span>
                <select name="facility_id" required>
                    @foreach ($env['facility_options'] as $facilityId => $facilityName)
                        <option value="{{ $facilityId }}">{{ $facilityName }}</option>
                    @endforeach
                </select>
            </label>
            <div class="env-field-pair">
                <label class="env-field">
                    <span>Código</span>
                    <input type="text" name="code" maxlength="60" placeholder="Ej. DN-03" required>
                </label>
                <label class="env-field">
                    <span>Volumen (m³)</span>
                    <input type="number" step="any" min="0" name="reported_volume_m3" placeholder="Opcional">
                </label>
            </div>
            <label class="env-field">
                <span>Nombre del punto</span>
                <input type="text" name="name" maxlength="150" placeholder="Ej. Descarga oriente" required>
            </label>
            <label class="env-field">
                <span>Destino</span>
                <select name="destination">
                    @foreach ($env['destinations'] as $destination)
                        <option>{{ $destination }}</option>
                    @endforeach
                </select>
            </label>
            <fieldset class="env-field env-field-wide env-checks">
                <legend>Parámetros aplicables</legend>
                @foreach (config('environmental.parameters') as $key => $parameter)
                    <label><input type="checkbox" name="parameters[]" value="{{ $key }}"> {{ $parameter['label'] }}</label>
                @endforeach
            </fieldset>
        </div>
        <div class="env-callout" role="status" aria-live="polite" data-demo-form-result hidden></div>
        <div class="env-dialog-actions">
            <button class="env-button secondary" type="button" data-dialog-close>Cancelar</button>
            <button class="env-button" type="submit">Guardar punto</button>
        </div>
    </form>
</dialog>

@include('prototype.sections.partials.modal-registrar-medicion')
