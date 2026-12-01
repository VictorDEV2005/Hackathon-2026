@extends('layouts.hydromap')

@section('title', $page['title'])

@section('content')
    @php($environmental = in_array($page['slug'], ['aguas-residuales', 'cumplimiento', 'laboratorios'], true))
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $page['title'] }}</h1>
            <p class="intro">{{ $page['description'] }}</p>
        </div>
        @unless ($environmental)
            <span class="demo-label"><span aria-hidden="true"></span> Prototipo · Datos ficticios</span>
        @endunless
    </div>

    @if ($page['slug'] === 'dashboard')
        <section class="metric-grid" aria-label="Indicadores del periodo">
            @foreach ($dashboardMetrics as $metric)
                <article class="metric-card">
                    <p>{{ $metric['label'] }}</p>
                    <strong>{{ $metric['value'] }}</strong>
                    <span class="metric-detail {{ $metric['tone'] }}">{{ $metric['detail'] }}</span>
                </article>
            @endforeach
        </section>

        <div class="dashboard-grid">
            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>Consumo por instalación</h2>
                        <p>Distribución del periodo seleccionado</p>
                    </div>
                    <a class="text-link" href="{{ route('prototype.show', 'instalaciones') }}">Ver instalaciones</a>
                </div>
                <div class="installation-list">
                    @foreach ($dashboardInstallations as $installation)
                        <article class="installation-row">
                            <span class="installation-mark" aria-hidden="true">{{ substr($installation['name'], 0, 1) }}</span>
                            <div class="installation-info">
                                <strong>{{ $installation['name'] }}</strong>
                                <span>{{ $installation['region'] }}</span>
                            </div>
                            <strong class="row-value">{{ $installation['consumption'] }}</strong>
                            <span class="status-pill {{ $installation['tone'] }}">{{ $installation['status'] }}</span>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="panel alert-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Atención requerida</h2>
                        <p>Seguimiento de demostración</p>
                    </div>
                    <a class="text-link" href="{{ route('prototype.show', 'alertas') }}">Ver alertas</a>
                </div>
                <article class="alert-item">
                    <span class="alert-indicator high" aria-hidden="true"></span>
                    <div>
                        <strong>Consumo inusual</strong>
                        <p>Planta Querétaro · 18% sobre el promedio</p>
                        <span>Hoy, 09:42 · Sin asignar</span>
                    </div>
                </article>
                <article class="alert-item">
                    <span class="alert-indicator medium" aria-hidden="true"></span>
                    <div>
                        <strong>Muestreo próximo</strong>
                        <p>Descarga norte · Planta Querétaro</p>
                        <span>Programado para el 12 dic 2026</span>
                    </div>
                </article>
                <div class="environment-summary">
                    <span>Mediciones dentro de criterio</span>
                    <strong>92%</strong>
                    <div class="progress-track" role="img" aria-label="92 por ciento de mediciones dentro del criterio">
                        <span style="width: 92%"></span>
                    </div>
                    <small>Criterios ambientales ilustrativos</small>
                </div>
            </section>
        </div>
    @elseif ($environmental)
        @include('prototype.environment')
    @else
        @if ($page['slug'] === 'hydromap-3d')
            <section class="map-preview" aria-label="Vista previa ilustrativa del visor HidroMap 3D">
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
@endsection
