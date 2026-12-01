@php
    $env = app(\App\Services\EnvironmentalData::class)->all();
    $demo = $env['source'] === 'demo';
    $studies = collect($env['studies']);
    $expiring = collect($env['laboratories'])->whereIn('state', ['Por vencer', 'Vencida'])->count();
@endphp

@include('prototype.sections.partials.flash')

<div class="env-toolbar">
    <button class="env-button secondary" type="button" data-dialog-open="dialog-adjuntar-informe">Adjuntar informe</button>
    <button class="env-button" type="button" data-dialog-open="dialog-solicitar-muestreo">Solicitar muestreo</button>
</div>

<section class="metric-grid" aria-label="Resumen de estudios">
    <article class="metric-card">
        <p>Estudios programados</p>
        <strong>{{ $studies->where('state', 'Programado')->count() }}</strong>
        <span class="metric-detail">Próximo: {{ $env['summary']['next_sample'] }}</span>
    </article>
    <article class="metric-card">
        <p>En análisis</p>
        <strong>{{ $studies->where('state', 'En análisis')->count() }}</strong>
        <span class="metric-detail notice">Resultado pendiente de recibir</span>
    </article>
    <article class="metric-card">
        <p>Resultados recibidos</p>
        <strong>{{ $studies->where('state', 'Recibido')->count() }}</strong>
        <span class="metric-detail positive">Con informe adjunto</span>
    </article>
    <article class="metric-card">
        <p>Laboratorios en directorio</p>
        <strong>{{ count($env['laboratories']) }}</strong>
        <span class="metric-detail {{ $expiring ? 'notice' : 'positive' }}">{{ $expiring ? $expiring . ' acreditación por revisar' : 'Acreditaciones vigentes' }}</span>
    </article>
</section>

<section class="panel env-section" aria-labelledby="estudios-title">
    <div class="panel-heading">
        <div>
            <h2 id="estudios-title">Estudios y resultados</h2>
            <p>Cada solicitud queda vinculada a una instalación y un punto de descarga.</p>
        </div>
    </div>
    <div class="env-table-wrap">
        <table class="env-table">
            <thead>
                <tr>
                    <th scope="col">Estudio</th>
                    <th scope="col">Laboratorio</th>
                    <th scope="col">Instalación · Punto</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Informe</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($studies as $study)
                    <tr>
                        <th scope="row"><strong>{{ $study['folio'] }}</strong> · {{ $study['title'] }}</th>
                        <td>{{ $study['laboratory'] }}</td>
                        <td>{{ $study['installation'] }} · {{ $study['point'] }}</td>
                        <td>{{ $study['date'] }}</td>
                        <td><span class="status-pill {{ $study['tone'] }}">{{ $study['state'] }}</span></td>
                        <td>
                            @if ($study['report'])
                                <span class="env-chip">{{ $study['report'] }}</span>
                            @else
                                <span class="env-muted">Sin informe</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="env-empty">Sin estudios solicitados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel env-section" aria-labelledby="directorio-title">
    <div class="panel-heading">
        <div>
            <h2 id="directorio-title">Directorio de laboratorios</h2>
            <p>Acreditación, vigencia y alcance de análisis de cada laboratorio.</p>
        </div>
    </div>
    <div class="env-lab-grid">
        @forelse ($env['laboratories'] as $laboratory)
            <article class="env-lab-card">
                <div class="env-lab-heading">
                    <h3>{{ $laboratory['name'] }}</h3>
                    <span class="status-pill {{ $laboratory['tone'] }}">{{ $laboratory['state'] }}</span>
                </div>
                <dl>
                    <div><dt>Referencia</dt><dd>{{ $laboratory['reference'] }}</dd></div>
                    <div><dt>Acreditación</dt><dd>{{ $laboratory['accreditation'] }}</dd></div>
                    <div><dt>Alcance</dt><dd>{{ $laboratory['scope'] }}</dd></div>
                </dl>
                <div class="env-chips">
                    @forelse ($laboratory['documents'] as $document)
                        <span class="env-chip">{{ $document }}</span>
                    @empty
                        <span class="env-muted">Sin documentos cargados</span>
                    @endforelse
                </div>
            </article>
        @empty
            <p class="env-empty">Aún no hay laboratorios registrados.</p>
        @endforelse
    </div>
</section>

<div class="env-two-columns">
    <section class="panel env-section" aria-labelledby="historial-title">
        <div class="panel-heading">
            <div>
                <h2 id="historial-title">Historial por instalación</h2>
                <p>Estudios solicitados y resultados recibidos en 2026.</p>
            </div>
        </div>
        <div class="env-table-wrap">
            <table class="env-table">
                <thead>
                    <tr>
                        <th scope="col">Instalación</th>
                        <th scope="col">Estudios</th>
                        <th scope="col">Recibidos</th>
                        <th scope="col">Último estudio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($env['history_by_installation'] as $row)
                        <tr>
                            <th scope="row">{{ $row['installation'] }}</th>
                            <td>{{ $row['studies'] }}</td>
                            <td>{{ $row['received'] }}</td>
                            <td>{{ $row['last'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel env-section env-proposal" aria-labelledby="cotizaciones-title">
        <div class="panel-heading">
            <div>
                <h2 id="cotizaciones-title">Cotizaciones y contratación</h2>
                <p>Propuesta visual · Servicio futuro</p>
            </div>
            <span class="status-pill muted">Próximamente</span>
        </div>
        <p class="env-muted">Compara precios y tiempos de entrega de laboratorios acreditados y contrata el muestreo desde HydroMap.</p>
        <button class="env-button secondary" type="button" disabled>Solicitar cotización</button>
    </section>
</div>

<dialog class="env-dialog" id="dialog-solicitar-muestreo" aria-labelledby="solicitar-muestreo-title">
    <form class="env-form" method="POST" action="{{ route('environmental.samples.store') }}"
        @if ($demo) data-demo-form="Solicitud simulada: conecta la base de datos para guardarla." @endif>
        @csrf
        <div class="env-dialog-heading">
            <div>
                <h2 id="solicitar-muestreo-title">Solicitar muestreo</h2>
                <p>La solicitud queda vinculada a una instalación y un punto de descarga.</p>
            </div>
            <button class="icon-button" type="button" aria-label="Cerrar" data-dialog-close>✕</button>
        </div>
        <div class="env-form-grid">
            <label class="env-field env-field-wide">
                <span>Instalación y punto de descarga</span>
                <select name="discharge_point_id" required>
                    @foreach ($env['points'] as $id => $point)
                        <option value="{{ $id }}">{{ $point['installation'] }} · {{ $point['code'] }} {{ $point['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Laboratorio</span>
                <select name="laboratory_id" required>
                    @foreach ($env['laboratories'] as $laboratory)
                        <option value="{{ $laboratory['id'] }}">{{ $laboratory['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Fecha propuesta</span>
                <input type="date" name="scheduled_at" min="{{ now()->toDateString() }}" value="{{ now()->addWeek()->toDateString() }}" required>
            </label>
            <fieldset class="env-field env-field-wide env-checks">
                <legend>Parámetros a analizar</legend>
                @foreach (config('environmental.parameters') as $key => $parameter)
                    <label><input type="checkbox" name="parameters[]" value="{{ $key }}"> {{ $parameter['label'] }}</label>
                @endforeach
            </fieldset>
            <label class="env-field env-field-wide">
                <span>Observaciones</span>
                <textarea name="notes" rows="2" placeholder="Accesos, horarios o indicaciones para el muestreo"></textarea>
            </label>
        </div>
        <div class="env-callout" role="status" aria-live="polite" data-demo-form-result hidden></div>
        <div class="env-dialog-actions">
            <button class="env-button secondary" type="button" data-dialog-close>Cancelar</button>
            <button class="env-button" type="submit">Enviar solicitud</button>
        </div>
    </form>
</dialog>

<dialog class="env-dialog" id="dialog-adjuntar-informe" aria-labelledby="adjuntar-informe-title">
    <form class="env-form" method="POST" action="{{ route('environmental.reports.store') }}" enctype="multipart/form-data"
        @if ($demo) data-demo-form="Informe simulado: conecta la base de datos para guardarlo." @endif>
        @csrf
        <div class="env-dialog-heading">
            <div>
                <h2 id="adjuntar-informe-title">Adjuntar informe de laboratorio</h2>
                <p>Identifica el estudio para conservar la evidencia.</p>
            </div>
            <button class="icon-button" type="button" aria-label="Cerrar" data-dialog-close>✕</button>
        </div>
        <div class="env-form-grid">
            <label class="env-field env-field-wide">
                <span>Estudio</span>
                <select name="sample_id" required>
                    @foreach ($studies->whereIn('state', ['En análisis', 'Programado']) as $study)
                        <option value="{{ $study['id'] }}">{{ $study['folio'] }} · {{ $study['title'] }} · {{ $study['point'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Fecha de recepción</span>
                <input type="date" name="received_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
            </label>
            <label class="env-field">
                <span>Archivo del informe (PDF)</span>
                <input type="file" name="report" accept=".pdf" required>
            </label>
            <label class="env-field env-field-wide">
                <span>Observaciones</span>
                <textarea name="notes" rows="2"></textarea>
            </label>
        </div>
        <div class="env-callout" role="status" aria-live="polite" data-demo-form-result hidden></div>
        <div class="env-dialog-actions">
            <button class="env-button secondary" type="button" data-dialog-close>Cancelar</button>
            <button class="env-button" type="submit">Adjuntar informe</button>
        </div>
    </form>
</dialog>
