@extends('layouts.hydromap')

@section('title', $meter->code)

@php
    use App\Models\MeterReading;
@endphp

@section('content')
    @php($last = $meter->latestReading)
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $meter->code }} · {{ $meter->name }}</h1>
            <p class="intro">{{ $meter->facility->name }}@if ($meter->area) · Área de {{ mb_strtolower($meter->area->name) }}@endif</p>
        </div>
        <div class="heading-actions">
            <a class="button" href="{{ route('meters.edit', $meter) }}">Editar</a>
            @if ($meter->isActive())
                <button class="button button-primary" type="button" data-reading-open="{{ $meter->code }}">Registrar lectura</button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="flash-message" role="status">✓ {{ session('status') }}</div>
    @endif

    @unless ($meter->isActive())
        <div class="flash-message is-error" role="status">Este medidor está inactivo y no admite nuevas lecturas. Actívalo desde "Editar".</div>
    @endunless

    <section class="metric-grid is-triple" aria-label="Resumen del medidor">
        <article class="metric-card"><p>Última lectura</p><strong>{{ $last ? MeterReading::format($last->value).' '.$meter->unitLabel() : 'Sin lecturas' }}</strong></article>
        <article class="metric-card"><p>Actualizado</p><strong>{{ $last?->local_read_at->translatedFormat('d M Y') ?? '—' }}</strong></article>
        <article class="metric-card"><p>Captura</p><strong>{{ $meter->capture_method === 'manual' ? 'Manual' : 'Automática' }}</strong></article>
    </section>

    <section class="panel" aria-labelledby="chart-title">
        <div class="panel-heading"><div><h2 id="chart-title">Historial de consumo · {{ $meter->code }}</h2><p>% del máximo diario del mes</p></div></div>
        <x-line-chart :values="$daily" label="Historial de consumo diario de {{ $meter->code }}" unit="m³"/>
    </section>

    <section class="panel config-panel" aria-labelledby="readings-title">
        <div class="panel-heading">
            <div><h2 id="readings-title">Lecturas recientes</h2></div>
            <a class="text-link" href="{{ route('meters.history', ['meter' => $meter->code]) }}">Ver historial completo</a>
        </div>
        <div class="table-scroll">
            <table class="data-table is-wide">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Medidor</th>
                        <th scope="col">Instalación</th>
                        <th scope="col">Lectura</th>
                        <th scope="col">Consumo</th>
                        <th scope="col">Observaciones</th>
                        <th scope="col">Evidencia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($readings as $reading)
                        <tr>
                            <th scope="row">{{ $reading->local_read_at->translatedFormat('d M Y · H:i') }}</th>
                            <td>{{ $meter->code }}</td>
                            <td>{{ $meter->facility->name }}</td>
                            <td>{{ MeterReading::format($reading->value) }} {{ $meter->unitLabel() }}</td>
                            <td>{{ $reading->is_baseline ? 'Línea base' : MeterReading::format($reading->consumption).' '.$meter->unitLabel() }}</td>
                            <td>{{ $reading->notes ?? '—' }}</td>
                            <td>
                                @if ($reading->evidence_path)
                                    <a class="table-link" href="{{ route('readings.evidence', $reading) }}">Ver foto</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Este medidor aún no tiene lecturas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <a class="button" href="{{ route('meters.index') }}">Volver a medidores</a>

    @include('meters._reading-dialog')
@endsection
