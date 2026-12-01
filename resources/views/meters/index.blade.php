@extends('layouts.hydromap')

@section('title', $page['title'])

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $page['title'] }}</h1>
            <p class="intro">{{ $page['description'] }}</p>
        </div>
        <a class="button button-primary" href="#history-title">Ver historial</a>
    </div>

    @if (session('status'))
        <div class="flash-message" role="status">✓ {{ session('status') }}</div>
    @endif

    <section class="panel config-panel" aria-labelledby="inventory-title">
        <div class="panel-heading"><div><h2 id="inventory-title">Inventario</h2></div></div>
        <div class="table-scroll">
            <table class="data-table is-wide">
                <thead>
                    <tr>
                        <th scope="col">ID / medidor</th>
                        <th scope="col">Instalación</th>
                        <th scope="col">Área</th>
                        <th scope="col">Lectura / unidad</th>
                        <th scope="col">Actualizado</th>
                        <th scope="col">Captura</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($meters as $meter)
                        @php
                            $last = $meter->latestReading;
                            $stale = $meter->isStale();
                        @endphp
                        <tr>
                            <th scope="row"><a class="table-link" href="{{ route('meters.show', $meter) }}">{{ $meter->code }} · {{ $meter->name }}</a></th>
                            <td>{{ $meter->facility->name }}</td>
                            <td>{{ $meter->area?->name ?? '—' }}</td>
                            <td>{{ $last ? \App\Models\MeterReading::format($last->value).' '.$meter->unitLabel() : 'Sin lecturas' }}</td>
                            <td>{{ $last?->read_at->translatedFormat('d M') ?? '—' }}</td>
                            <td>{{ $meter->capture_method === 'manual' ? 'Manual' : 'Automática' }}</td>
                            <td><span class="status-pill {{ $stale ? 'notice' : 'positive' }}">{{ $stale ? 'Sin actualizar' : 'Activo' }}</span></td>
                            <td>
                                <button class="table-link table-button" type="button" data-reading-open="{{ $meter->code }}">Registrar lectura</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Aún no hay medidores registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel smart-meters" aria-labelledby="smart-title">
        <h2 id="smart-title">Medidores inteligentes</h2>
        <p>La gestión actual admite captura manual.</p>
        <p>Integración automática representada como servicio futuro.</p>
    </section>

    <section class="panel config-panel" aria-labelledby="history-title">
        <div class="panel-heading"><div><h2 id="history-title">Historial reciente</h2><p>Últimas lecturas de todos los medidores</p></div></div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Fecha y hora</th>
                        <th scope="col">Medidor</th>
                        <th scope="col">Instalación</th>
                        <th scope="col">Lectura</th>
                        <th scope="col">Consumo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentReadings as $reading)
                        <tr>
                            <td>{{ $reading->read_at->translatedFormat('d M Y · H:i') }}</td>
                            <th scope="row">{{ $reading->meter->code }}</th>
                            <td>{{ $reading->meter->facility->name }}</td>
                            <td>{{ \App\Models\MeterReading::format($reading->value) }} {{ $reading->meter->unitLabel() }}</td>
                            <td>{{ $reading->is_baseline ? 'Línea base' : \App\Models\MeterReading::format($reading->consumption).' '.$reading->meter->unitLabel() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Aún no hay lecturas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($meters->isNotEmpty())
        <a class="button button-primary" href="{{ route('meters.show', $meters->first()) }}">Detalle de {{ $meters->first()->code }}</a>
    @endif

    @include('meters._reading-dialog')
@endsection
