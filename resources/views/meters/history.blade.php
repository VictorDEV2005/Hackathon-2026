@extends('layouts.hydromap')

@section('title', 'Historial de lecturas')

@php
    use App\Models\MeterReading;
@endphp

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>Historial de lecturas</h1>
            <p class="intro">Consulta todas las lecturas, de la más reciente a la más antigua.</p>
        </div>
        <a class="button" href="{{ route('meters.index') }}">Volver a medidores</a>
    </div>

    <section class="panel config-panel" aria-labelledby="filters-title">
        <div class="panel-heading"><div><h2 id="filters-title">Filtros</h2></div></div>
        <form class="filter-bar" method="GET" action="{{ route('meters.history') }}" novalidate>
            <div>
                <label for="filter-meter">Medidor</label>
                <select id="filter-meter" name="meter">
                    <option value="">Todos</option>
                    @foreach ($meters as $meter)
                        <option value="{{ $meter->code }}" @selected(($filters['meter'] ?? null) === $meter->code)>{{ $meter->code }} · {{ $meter->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-from">Desde</label>
                <input id="filter-from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" @class(['has-error' => $errors->has('from')])>
                <p class="field-error">{{ $errors->first('from') }}</p>
            </div>
            <div>
                <label for="filter-to">Hasta</label>
                <input id="filter-to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" @class(['has-error' => $errors->has('to')])>
                <p class="field-error">{{ $errors->first('to') }}</p>
            </div>
            <div class="filter-actions">
                <button class="button button-primary" type="submit">Filtrar</button>
                <a class="button" href="{{ route('meters.history') }}">Limpiar</a>
            </div>
        </form>
    </section>

    <section class="panel config-panel" aria-labelledby="results-title">
        <div class="panel-heading">
            <div><h2 id="results-title">Lecturas</h2><p>{{ $readings->total() }} {{ $readings->total() === 1 ? 'lectura' : 'lecturas' }}</p></div>
        </div>
        <div class="table-scroll">
            <table class="data-table is-wide">
                <thead>
                    <tr>
                        <th scope="col">Fecha y hora</th>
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
                            <td><a class="table-link" href="{{ route('meters.show', $reading->meter) }}">{{ $reading->meter->code }}</a></td>
                            <td>{{ $reading->meter->facility->name }}</td>
                            <td>{{ MeterReading::format($reading->value) }} {{ $reading->meter->unitLabel() }}</td>
                            <td>{{ $reading->is_baseline ? 'Línea base' : MeterReading::format($reading->consumption).' '.$reading->meter->unitLabel() }}</td>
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
                        <tr><td colspan="7">No hay lecturas con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($readings->hasPages())
            <nav class="pager" aria-label="Paginación del historial">
                @if ($readings->onFirstPage())
                    <span class="button is-disabled" aria-disabled="true">Anterior</span>
                @else
                    <a class="button" href="{{ $readings->previousPageUrl() }}" rel="prev">Anterior</a>
                @endif
                <span>Página {{ $readings->currentPage() }} de {{ $readings->lastPage() }}</span>
                @if ($readings->hasMorePages())
                    <a class="button" href="{{ $readings->nextPageUrl() }}" rel="next">Siguiente</a>
                @else
                    <span class="button is-disabled" aria-disabled="true">Siguiente</span>
                @endif
            </nav>
        @endif
    </section>
@endsection
