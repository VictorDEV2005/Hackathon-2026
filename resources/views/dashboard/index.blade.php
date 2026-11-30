@extends('layouts.hydromap')

@section('title', 'Dashboard y análisis de consumo · HydroMap')

@section('breadcrumb')
    <span>General</span>
    <i data-lucide="chevron-right"></i>
    <strong>Dashboard y análisis de consumo</strong>
@endsection

@section('topbar_controls')
    <form method="GET" action="{{ route('dashboard.index') }}" class="hm-filter-bar" id="dashboardFilterForm">
        <label class="hm-select-group">
            <span class="hm-sr-only">Seleccionar instalación</span>
            <i data-lucide="building-2"></i>
            <select name="facility_id" onchange="this.form.submit()">
                <option value="">Toda la empresa</option>
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" {{ ($selectedFacility?->id === $facility->id) ? 'selected' : '' }}>
                        {{ $facility->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="hm-select-group">
            <span class="hm-sr-only">Seleccionar periodo</span>
            <i data-lucide="calendar"></i>
            <select name="period" onchange="this.form.submit()">
                @foreach ($availablePeriods as $period)
                    <option value="{{ $period['value'] }}" {{ ($analytics['period_month'] === $period['value']) ? 'selected' : '' }}>
                        {{ $period['label'] }}
                    </option>
                @endforeach
            </select>
        </label>

        <input type="hidden" name="compare_period" id="hiddenComparePeriod" value="{{ $analytics['compare_period_month'] }}">
        <input type="hidden" name="granularity" id="hiddenGranularity" value="{{ $analytics['granularity'] }}">
    </form>
@endsection

@section('content')
    @php
        $kpis = $analytics['kpis'];
        $variation = $kpis['variation_percentage'];
        $progress = $kpis['target_progress_percentage'];
    @endphp

    <section class="hm-page-header">
        <div>
            <h1 class="hm-h1">Dashboard y análisis de consumo</h1>
            <p class="hm-subtitle">
                Alcance: <strong>{{ $selectedFacility ? $selectedFacility->name : 'Toda la empresa' }}</strong>
                · Periodo: <strong>{{ $analytics['period_label'] }}</strong>
            </p>
        </div>

        <a href="{{ route('readings.create') }}" class="hm-btn hm-btn-primary">
            <i data-lucide="plus-circle"></i>
            <span>Registrar lectura</span>
        </a>
    </section>

    <section class="hm-kpi-grid" aria-label="Indicadores clave de consumo">
        <article class="hm-card hm-kpi-card">
            <div class="hm-kpi-top">
                <span class="hm-kpi-label">Consumo acumulado</span>
                <span class="hm-kpi-icon is-teal"><i data-lucide="droplet"></i></span>
            </div>
            <div class="hm-kpi-value">{{ number_format($kpis['total_consumption_m3'], 2) }} <small>m³</small></div>
            <div class="hm-kpi-meta">
                Promedio diario: <strong>{{ number_format($kpis['daily_average_m3'], 2) }} m³/día</strong>
            </div>
        </article>

        <article class="hm-card hm-kpi-card">
            <div class="hm-kpi-top">
                <span class="hm-kpi-label">Costo estimado del periodo</span>
                <span class="hm-kpi-icon is-navy"><i data-lucide="banknote"></i></span>
            </div>
            @if ($kpis['total_cost_mxn'] !== null)
                <div class="hm-kpi-value">${{ number_format($kpis['total_cost_mxn'], 2) }} <small>MXN</small></div>
                <div class="hm-kpi-meta">
                    Tarifa vigente: <strong>${{ number_format($kpis['rate_per_m3'], 2) }} MXN/m³</strong>
                </div>
            @else
                <div class="hm-kpi-value is-muted">No disponible</div>
                <div class="hm-kpi-meta">Sin tarifa vigente configurada</div>
            @endif
        </article>

        <article class="hm-card hm-kpi-card">
            <div class="hm-kpi-top">
                <span class="hm-kpi-label">Variación vs. {{ $analytics['compare_period_label'] }}</span>
                <span class="hm-kpi-icon is-green"><i data-lucide="trending-down"></i></span>
            </div>
            @if ($variation !== null)
                <div class="hm-kpi-value">{{ $variation > 0 ? '+' : '' }}{{ number_format($variation, 1) }}%</div>
                <div class="hm-kpi-meta">
                    @if ($variation <= 0)
                        <span class="hm-pill is-positive">Reducción de consumo ({{ number_format($kpis['previous_consumption_m3'], 2) }} m³ prev.)</span>
                    @else
                        <span class="hm-pill is-warning">Incremento de consumo ({{ number_format($kpis['previous_consumption_m3'], 2) }} m³ prev.)</span>
                    @endif
                </div>
            @else
                <div class="hm-kpi-value is-muted">No disponible</div>
                <div class="hm-kpi-meta">Sin periodo anterior comparable</div>
            @endif
        </article>

        <article class="hm-card hm-kpi-card">
            <div class="hm-kpi-top">
                <span class="hm-kpi-label">Avance respecto a la meta</span>
                <span class="hm-kpi-icon is-teal"><i data-lucide="target"></i></span>
            </div>
            @if ($progress !== null)
                <div class="hm-kpi-value">{{ number_format($progress, 1) }}%</div>
                <div class="hm-progress-track" role="progressbar" aria-valuenow="{{ min(100, $progress) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="hm-progress-fill {{ $progress > 100 ? 'is-danger' : '' }}" style="width: {{ min(100, $progress) }}%"></div>
                </div>
                <div class="hm-kpi-meta">
                    Meta: <strong>{{ number_format($kpis['target_volume_m3'], 2) }} m³</strong>
                </div>
            @else
                <div class="hm-kpi-value is-muted">No disponible</div>
                <div class="hm-kpi-meta">Sin meta configurada para este periodo</div>
            @endif
        </article>

        <article class="hm-card hm-kpi-card">
            <div class="hm-kpi-top">
                <span class="hm-kpi-label">Proyección al cierre de mes</span>
                <span class="hm-kpi-icon is-navy"><i data-lucide="calendar-clock"></i></span>
            </div>
            <div class="hm-kpi-value">{{ number_format($kpis['projected_consumption_m3'], 2) }} <small>m³</small></div>
            <div class="hm-kpi-meta">
                @if ($kpis['projected_cost_mxn'] !== null)
                    Costo proyectado: <strong>${{ number_format($kpis['projected_cost_mxn'], 2) }} MXN</strong>
                @else
                    Costo proyectado: <strong>No disponible</strong>
                @endif
            </div>
        </article>
    </section>

    <section class="hm-analytics-grid">
        <article class="hm-card hm-chart-card">
            <div class="hm-card-header">
                <div>
                    <h2 class="hm-h2">Tendencia y comparación de periodos</h2>
                    <p class="hm-card-desc">Comparativa entre {{ $analytics['period_label'] }} y {{ $analytics['compare_period_label'] }}</p>
                </div>

                <div class="hm-chart-controls">
                    <label class="hm-inline-label">
                        <span>Comparar con:</span>
                        <select id="comparePeriodSelect" class="hm-select-sm">
                            @foreach ($availablePeriods as $period)
                                <option value="{{ $period['value'] }}" {{ ($analytics['compare_period_month'] === $period['value']) ? 'selected' : '' }}>
                                    {{ $period['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <div class="hm-segmented" role="group" aria-label="Temporalidad de tendencia">
                        <button type="button" class="hm-seg-btn {{ $analytics['granularity'] === 'daily' ? 'is-active' : '' }}" data-granularity="daily">Diaria</button>
                        <button type="button" class="hm-seg-btn {{ $analytics['granularity'] === 'weekly' ? 'is-active' : '' }}" data-granularity="weekly">Semanal</button>
                        <button type="button" class="hm-seg-btn {{ $analytics['granularity'] === 'monthly' ? 'is-active' : '' }}" data-granularity="monthly">Mensual</button>
                    </div>
                </div>
            </div>

            <div class="hm-legend">
                <span class="hm-legend-item"><i class="hm-dot is-current"></i> {{ $analytics['period_label'] }} (m³)</span>
                <span class="hm-legend-item" id="compareLegendItem"><i class="hm-dot is-previous"></i> {{ $analytics['compare_period_label'] }} (m³)</span>
            </div>

            <div class="hm-chart-stage" id="consumptionChartStage" data-trends='@json($analytics["trends"])' data-initial-granularity="{{ $analytics['granularity'] }}"></div>
        </article>

        <article class="hm-card hm-distribution-card">
            <div class="hm-card-header">
                <div>
                    <h2 class="hm-h2">
                        {{ $analytics['distribution_mode'] === 'area' ? 'Distribución por área' : 'Distribución por instalación' }}
                    </h2>
                    <p class="hm-card-desc">Participación sobre el volumen total del periodo</p>
                </div>
            </div>

            @if (count($analytics['distribution']) > 0)
                <ul class="hm-dist-list">
                    @foreach ($analytics['distribution'] as $item)
                        <li class="hm-dist-item">
                            <div class="hm-dist-row">
                                <div>
                                    <span class="hm-dist-title">{{ $item['name'] }}</span>
                                    <span class="hm-dist-sub">{{ $item['subtitle'] }}</span>
                                </div>
                                <div class="hm-dist-values">
                                    <strong>{{ number_format($item['volume_m3'], 2) }} m³</strong>
                                    <span>{{ number_format($item['share_percentage'], 1) }}%</span>
                                </div>
                            </div>
                            <div class="hm-progress-track">
                                <div class="hm-progress-fill" style="width: {{ min(100, $item['share_percentage']) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="hm-empty-state">No existen registros de distribución para el alcance seleccionado.</p>
            @endif
        </article>
    </section>
@endsection

@push('scripts')
    @vite(['resources/js/dashboard.js'])
@endpush