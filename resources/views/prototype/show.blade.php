@extends('layouts.hydromap')

@section('title', $page['title'])

@section('content')
    @php
        use App\Support\Format;
        $isDashboard = $page['slug'] === 'dashboard';
    @endphp
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $isDashboard ? 'Desempeño hídrico' : $page['title'] }}</h1>
            <p class="intro">
                @if ($isDashboard && request()->filled('lectura'))
                    Lectura incorporada al periodo.
                @else
                    {{ $page['description'] }}
                @endif
            </p>
        </div>
        @if ($isDashboard)
            <div class="heading-actions">
                @if ($dialogOptions->isNotEmpty())
                    <button class="button button-primary" type="button" data-reading-open>Registrar lectura</button>
                @endif
                <a class="button" href="{{ route('consumption.index') }}">Ver consumo</a>
            </div>
        @else
            <span class="demo-label"><span aria-hidden="true"></span> Prototipo · Datos ficticios</span>
        @endif
    </div>

    @if (session('status'))
        <div class="flash-message" role="status">✓ {{ session('status') }}</div>
    @endif

    @if ($isDashboard)
        <section class="metric-grid is-dense" aria-label="Indicadores del periodo">
            <article class="metric-card"><p>Consumo total</p><strong>{{ Format::volume($summary['total']) }}</strong><span class="metric-detail">{{ ucfirst($summary['month']->translatedFormat('F Y')) }}</span></article>
            <article class="metric-card"><p>Costo · MXN</p><strong>{{ Format::money($summary['cost']) }}</strong><span class="metric-detail">Tarifa demo ${{ number_format($summary['rate'], 0) }}/m³</span></article>
            <article class="metric-card"><p>Variación</p><strong>{{ Format::percent($summary['variation_pct'], 1) }}</strong><span class="metric-detail">vs. mes anterior</span></article>
            <article class="metric-card"><p>Meta mensual</p><strong>{{ Format::percent($summary['target_pct']) }}</strong><span class="metric-detail">del objetivo</span></article>
            <article class="metric-card"><p>Descarga</p><strong>5.680 m³</strong><span class="metric-detail">Volumen reportado</span></article>
            <article class="metric-card"><p>Dentro del criterio</p><strong>92 %</strong><span class="metric-detail">Mediciones evaluadas</span></article>
            <article class="metric-card"><p>Alertas activas</p><strong>3</strong><span class="metric-detail">Por revisar</span></article>
        </section>

        <div class="chart-grid">
            <section class="panel">
                <div class="panel-heading"><div><h2>Consumo diario · % del máximo del periodo</h2></div></div>
                <x-line-chart :values="$summary['daily']" label="Consumo diario" unit="m³"/>
            </section>

            <section class="panel">
                <div class="panel-heading"><div><h2>Distribución por instalación</h2></div></div>
                <div class="bar-list">
                    @forelse ($summary['by_facility'] as $row)
                        <div class="bar-row">
                            <div><span>{{ $row['name'] }}</span><strong>{{ Format::volume($row['total']) }}</strong></div>
                            <div class="progress-track" role="img" aria-label="{{ $row['name'] }}: {{ Format::volume($row['total']) }}"><span style="width: {{ $row['bar'] }}%"></span></div>
                        </div>
                    @empty
                        <p class="intro">Sin lecturas con consumo en el periodo.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="chart-grid">
            <section class="panel">
                <div class="panel-heading"><div><h2>Evolución del costo · % del máximo del periodo</h2></div></div>
                <x-line-chart :values="$summary['cost_curve']" label="Evolución del costo acumulado" unit="MXN"/>
            </section>

            <section class="panel alert-panel">
                <div class="panel-heading"><div><h2>Alertas y próximos muestreos</h2></div><a class="text-link" href="{{ route('prototype.show', 'alertas') }}">Ver alertas</a></div>
                <ul class="plain-list">
                    <li>DQO próxima al criterio · Planta Norte</li>
                    <li>Muestreo de descarga PTAR-01 · 4 dic 2026</li>
                    <li>2 incidencias abiertas · 1 en investigación</li>
                </ul>
            </section>
        </div>

        <section class="quick-actions" aria-label="Accesos rápidos">
            <a class="quick-action" href="{{ route('meters.index') }}"><strong>Medidores</strong><span>Inventario e historial de lecturas</span></a>
            <a class="quick-action" href="{{ route('configuration.show') }}"><strong>Configuración</strong><span>Metas, tarifas y parámetros</span></a>
        </section>
    @else
        @if ($page['slug'] === 'hydromap-3d')
            <section class="map-preview" aria-label="Vista previa ilustrativa del visor HydroMap 3D">
                <div class="map-grid" aria-hidden="true"></div>
                <div class="map-overlay map-overlay-top">
                    <span class="map-dot"></span>
                    <strong>Vista de instalación</strong>
                    <span>Datos geoespaciales ilustrativos</span>
                </div>
                <div class="map-layer-card">
                    <strong>Capas</strong>
                    <span><i class="layer-dot water"></i>Medidores</span>
                    <span><i class="layer-dot green"></i>Descargas</span>
                    <span><i class="layer-dot amber"></i>Zonas de riesgo</span>
                </div>
                <div class="map-placeholder">
                    <span class="map-pin" aria-hidden="true">⌖</span>
                    <strong>El visor se muestra al habilitar el servicio</strong>
                    <span>La navegación básica permanece disponible.</span>
                </div>
            </section>
        @endif

        <section class="demo-card-grid" aria-label="Vista de demostración">
            @foreach ($demoCards as $card)
                <article class="panel demo-card">
                    <div class="demo-card-heading">
                        <span class="demo-card-mark" aria-hidden="true"></span>
                        <span class="status-pill {{ $card['tone'] }}">{{ $card['status'] }}</span>
                    </div>
                    <h2>{{ $card['title'] }}</h2>
                    <p>{{ $card['detail'] }}</p>
                    @if ($page['slug'] === 'hydromap-3d' && $loop->first)
                        <button class="button button-secondary" type="button" data-demo-action="Solicitud de información registrada en esta demostración.">Solicitar información</button>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if ($page['slug'] === 'dashboard')
        @include('meters._reading-dialog')
    @endif
@endsection
