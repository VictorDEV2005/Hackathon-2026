@php
    $env = app(\App\Services\EnvironmentalData::class)->all();
    $demo = $env['source'] === 'demo';
    $matrix = collect($env['matrix']);
    $stateCounts = $matrix->countBy('state');
@endphp

@include('prototype.sections.partials.flash')

<div class="env-toolbar">
    <a class="env-button secondary" href="{{ route('prototype.show', 'aguas-residuales') }}">Ver descargas</a>
    <button class="env-button secondary" type="button" data-dialog-open="dialog-registrar-medicion">Registrar medición</button>
    <button class="env-button" type="button" data-dialog-open="dialog-configurar-criterio">Configurar criterio</button>
</div>

<section class="env-state-grid" aria-label="Resumen de la evaluación">
    @foreach ($env['states'] as $key => $state)
        <article class="metric-card env-state-card">
            <p>{{ $state['label'] }}</p>
            <strong>{{ $stateCounts->get($key, 0) }}</strong>
            <span class="status-pill {{ $state['tone'] }}">{{ $stateCounts->get($key, 0) === 1 ? 'resultado' : 'resultados' }}</span>
        </article>
    @endforeach
</section>

<section class="panel env-section" aria-labelledby="matriz-title">
    <div class="panel-heading env-heading-wrap">
        <div>
            <h2 id="matriz-title">Matriz de evaluación · Datos ilustrativos</h2>
            <p>Cada resultado conserva el criterio y la versión con que se evaluó. {{ $env['proximity']['label'] }}</p>
        </div>
        <div class="env-filters">
            <label class="sr-only" for="matrix-point-filter">Filtrar por punto</label>
            <select class="context-select" id="matrix-point-filter" data-matrix-filter="point">
                <option value="">Todos los puntos</option>
                @foreach ($env['points'] as $id => $point)
                    <option value="{{ $id }}">{{ $point['code'] }} · {{ $point['name'] }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="matrix-state-filter">Filtrar por estado</label>
            <select class="context-select" id="matrix-state-filter" data-matrix-filter="state">
                <option value="">Todos los estados</option>
                @foreach ($env['states'] as $key => $state)
                    <option value="{{ $key }}">{{ $state['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="env-table-wrap">
        <table class="env-table" data-matrix>
            <thead>
                <tr>
                    <th scope="col">Punto</th>
                    <th scope="col">Parámetro</th>
                    <th scope="col">Resultado</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Criterio</th>
                    <th scope="col">Referencia</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Evidencia</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matrix as $row)
                    <tr data-point="{{ $row['point'] }}" data-state="{{ $row['state'] }}">
                        <th scope="row">{{ $env['points'][$row['point']]['name'] }}<small>{{ $env['points'][$row['point']]['installation'] }}</small></th>
                        <td>{{ $env['parameters'][$row['parameter']]['label'] ?? $row['parameter'] }}</td>
                        <td>{{ $row['result'] }} {{ $row['result'] !== '—' ? $row['unit'] : '' }}</td>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['criterion'] }}</td>
                        <td><code>{{ $row['reference'] }}</code></td>
                        <td>
                            @include('prototype.sections.partials.state', ['state' => $row['state']])
                            @if ($row['note'])
                                <small class="env-note">{{ $row['note'] }}</small>
                            @endif
                        </td>
                        <td>{{ $row['evidence'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="env-empty">Sin resultados registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="env-empty" data-matrix-empty hidden>No hay resultados con esos filtros.</p>
    </div>
    <p class="env-footnote">Los resultados se presentan como apoyo al seguimiento ambiental y no sustituyen una evaluación oficial.</p>
</section>

<div class="env-two-columns">
    <section class="panel env-section" aria-labelledby="criterios-title">
        <div class="panel-heading">
            <div>
                <h2 id="criterios-title">Criterios configurados</h2>
                <p>Por punto, parámetro y vigencia. Un cambio crea una versión nueva.</p>
            </div>
        </div>
        <div class="env-table-wrap">
            <table class="env-table">
                <thead>
                    <tr>
                        <th scope="col">Punto · Parámetro</th>
                        <th scope="col">Criterio</th>
                        <th scope="col">Vigente desde</th>
                        <th scope="col">Versión</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($env['criteria'] as $criterion)
                        <tr>
                            <th scope="row">{{ $env['points'][$criterion['point']]['name'] ?? '' }} · {{ $env['parameters'][$criterion['parameter']]['label'] ?? $criterion['parameter'] }}<small>{{ ($criterion['active'] ?? true) ? 'Vigente' : 'Versión anterior' }} · banda {{ (int) round(($criterion['proximity_band'] ?? 0) * 100) }} %</small></th>
                            <td>
                                @if ($criterion['type'] === 'range')
                                    {{ $criterion['min'] }} a {{ $criterion['max'] }} {{ $criterion['unit'] }}
                                @elseif ($criterion['type'] === 'max')
                                    ≤ {{ $criterion['max'] }} {{ $criterion['unit'] }}
                                @elseif ($criterion['type'] === 'min')
                                    ≥ {{ $criterion['min'] }} {{ $criterion['unit'] }}
                                @else
                                    No aplica
                                @endif
                            </td>
                            <td>{{ $criterion['valid_from'] }}</td>
                            <td><code>{{ $criterion['reference'] }} · {{ $criterion['version'] }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="env-empty">Sin criterios configurados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="env-stack">
        <section class="panel env-section" aria-labelledby="obligaciones-title">
            <div class="panel-heading">
                <div>
                    <h2 id="obligaciones-title">Próximas obligaciones</h2>
                    <p>Muestreos y documentos por atender.</p>
                </div>
            </div>
            <ul class="env-list">
                @forelse ($env['obligations'] as $obligation)
                    <li>
                        <span class="env-date">{{ $obligation['date'] }}</span>
                        <span><strong>{{ $obligation['title'] }}</strong><small>{{ $obligation['detail'] }}</small></span>
                    </li>
                @empty
                    <li><span class="env-muted">Sin obligaciones próximas.</span></li>
                @endforelse
            </ul>
        </section>

        <section class="panel env-section" aria-labelledby="referencias-title">
            <div class="panel-heading">
                <div>
                    <h2 id="referencias-title">Referencias normativas</h2>
                    <p>Aplicabilidad y límites sujetos a validación por instalación y punto.</p>
                </div>
            </div>
            <ul class="env-list">
                @foreach ($env['references'] as $reference)
                    <li><span><strong>{{ $reference['code'] }}</strong><small>{{ $reference['detail'] }}</small></span></li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

<dialog class="env-dialog" id="dialog-configurar-criterio" aria-labelledby="configurar-criterio-title">
    <form class="env-form" method="POST" action="{{ route('environmental.criteria.store') }}"
        @if ($demo) data-demo-form="Criterio simulado: conecta la base de datos para guardarlo." @endif>
        @csrf
        <div class="env-dialog-heading">
            <div>
                <h2 id="configurar-criterio-title">Configurar criterio</h2>
                <p>Cada cambio crea una versión nueva y cierra la anterior.</p>
            </div>
            <button class="icon-button" type="button" aria-label="Cerrar" data-dialog-close>✕</button>
        </div>
        <div class="env-form-grid">
            <label class="env-field">
                <span>Punto de descarga</span>
                <select name="discharge_point_id" required>
                    @foreach ($env['points'] as $id => $point)
                        <option value="{{ $id }}">{{ $point['code'] }} · {{ $point['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Parámetro</span>
                <select name="parameter_code" required>
                    @foreach (config('environmental.parameters') as $key => $parameter)
                        <option value="{{ $key }}">{{ $parameter['label'] }} ({{ $parameter['unit'] }})</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Tipo de criterio</span>
                <select name="type" required>
                    <option value="max">Límite máximo</option>
                    <option value="min">Límite mínimo</option>
                    <option value="range">Rango permitido</option>
                    <option value="not_applicable">No aplica (determinación explícita)</option>
                </select>
            </label>
            <div class="env-field-pair">
                <label class="env-field">
                    <span>Mínimo</span>
                    <input type="number" step="any" name="lower_limit" placeholder="Opcional">
                </label>
                <label class="env-field">
                    <span>Máximo</span>
                    <input type="number" step="any" name="upper_limit" placeholder="Ej. 200">
                </label>
            </div>
            <label class="env-field">
                <span>Unidad</span>
                <select name="unit" required>
                    @foreach ($env['units'] as $unit)
                        <option>{{ $unit }}</option>
                    @endforeach
                </select>
            </label>
            <div class="env-field-pair">
                <label class="env-field">
                    <span>Vigente desde</span>
                    <input type="date" name="effective_from" value="{{ now()->toDateString() }}" required>
                </label>
                <label class="env-field">
                    <span>Banda (%)</span>
                    <input type="number" step="1" min="0" max="100" name="proximity_percent" value="{{ (int) ($env['proximity']['default_band'] * 100) }}" required>
                </label>
            </div>
            <label class="env-field env-field-wide">
                <span>Referencia o justificación</span>
                <input type="text" name="reference" maxlength="200" placeholder="Norma, permiso de descarga o motivo de «No aplica»" required>
            </label>
            <label class="env-field env-field-wide env-inline-check">
                <input type="checkbox" name="is_illustrative" value="1" checked> Marcar como criterio ilustrativo
            </label>
        </div>
        <div class="env-callout" role="status" aria-live="polite" data-demo-form-result hidden></div>
        <div class="env-dialog-actions">
            <button class="env-button secondary" type="button" data-dialog-close>Cancelar</button>
            <button class="env-button" type="submit">Guardar criterio</button>
        </div>
    </form>
</dialog>

@include('prototype.sections.partials.modal-registrar-medicion')
