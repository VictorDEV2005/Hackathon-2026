@extends('layouts.hydromap')

@section('title', $page['title'])

@php
    use App\Models\MeterReading;
    use App\Support\Format;
@endphp

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $heading }}</h1>
            <p class="intro">{{ $subtitle }}</p>
        </div>
        @if ($reading)
            <a class="button button-primary" href="{{ route('prototype.show', 'dashboard') }}?lectura={{ $reading->id }}">Ver dashboard actualizado</a>
        @elseif ($dialogOptions->isNotEmpty())
            <button class="button button-primary" type="button" data-reading-open>Registrar lectura</button>
        @endif
    </div>

    @if (session('status'))
        <div class="flash-message" role="status">✓ {{ session('status') }}</div>
    @endif

    <section class="metric-grid is-dense" aria-label="Indicadores del periodo">
        <article class="metric-card"><p>Acumulado</p><strong>{{ Format::volume($summary['total']) }}</strong></article>
        <article class="metric-card"><p>Promedio diario</p><strong>{{ Format::volume($summary['average_daily']) }}</strong></article>
        <article class="metric-card"><p>Costo acumulado</p><strong>{{ Format::money($summary['cost']) }}</strong></article>
        <article class="metric-card"><p>Meta</p><strong>{{ Format::volume($summary['target']) }}</strong></article>
        <article class="metric-card"><p>Variación</p><strong>{{ Format::percent($summary['variation_pct'], 1) }}</strong></article>
        <article class="metric-card"><p>Proyección</p><strong>{{ Format::volume($summary['projection']) }}</strong></article>
    </section>

    <div class="chart-grid">
        <section class="panel">
            <div class="panel-heading"><div><h2>Comportamiento del consumo</h2><p>% del máximo diario del periodo</p></div></div>
            <x-line-chart :values="$summary['daily']" label="Comportamiento del consumo diario" unit="m³"/>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>Consumo por área</h2></div></div>
            <ul class="plain-list">
                @forelse ($summary['by_area'] as $area)
                    <li>{{ $area['name'] }} · {{ Format::percent($area['share']) }}</li>
                @empty
                    <li>Sin consumo registrado en el periodo.</li>
                @endforelse
                <li>Meta acumulada · {{ Format::percent($summary['target_pct']) }} del objetivo</li>
            </ul>
        </section>
    </div>

    <section class="panel config-panel" aria-labelledby="history-title">
        <div class="panel-heading"><div><h2 id="history-title">Historial de lecturas</h2></div></div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Medidor</th>
                        <th scope="col">Instalación</th>
                        <th scope="col">Lectura</th>
                        <th scope="col">Consumo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($readings as $row)
                        <tr @class(['is-highlighted' => $reading?->is($row)])>
                            <th scope="row">{{ $row->local_read_at->translatedFormat('d M Y') }}</th>
                            <td>{{ $row->meter->code }}</td>
                            <td>{{ $row->meter->facility->name }}</td>
                            <td>{{ MeterReading::format($row->value) }} {{ $row->meter->unitLabel() }}</td>
                            <td>{{ $row->is_baseline ? 'Línea base' : MeterReading::format($row->consumption).' '.$row->meter->unitLabel() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Aún no hay lecturas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('meters._reading-dialog')
@endsection
