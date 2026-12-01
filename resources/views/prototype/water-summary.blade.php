<section class="metric-grid water-metrics" aria-label="Indicadores de consumo">
    @foreach ([
        'Consumo (m³)' => $summary['consumption'], 'Promedio diario (m³)' => $summary['average'],
        'Costo (MXN)' => $summary['cost'], 'Variación (%)' => $summary['variation'],
        'Meta (m³)' => $summary['target'], 'Avance (%)' => $summary['progress'], 'Proyección (m³)' => $summary['projection'],
    ] as $label => $value)
        <article class="metric-card">
            <p>{{ $label }}</p>
            <strong @class(['metric-unavailable' => $value === null])>{{ $value === null ? 'Sin datos' : number_format($value, 2) }}</strong>
            @if ($label === 'Avance (%)' && $value !== null)
                <progress class="metric-progress" max="100" value="{{ min(100, $value) }}" aria-label="Avance de la meta"></progress>
            @endif
        </article>
    @endforeach
</section>
<div class="water-summary-grid">
<section class="panel">
    <h2>Consumo por instalación</h2>
    @php($maximumFacility = max(1, collect($summary['facilities'])->max('consumption') ?? 0))
    @forelse ($summary['facilities'] as $row)
        <div class="water-data-row">
            <span>{{ $row['name'] }}</span>
            <strong>{{ number_format($row['consumption'], 2) }} m³</strong>
            <span class="facility-chart-bar" aria-hidden="true" style="--bar-width: {{ 100 * $row['consumption'] / $maximumFacility }}%"></span>
        </div>
    @empty
        <p>Sin instalaciones en este alcance.</p>
    @endforelse
</section>
<section class="panel water-trends" aria-label="Tendencias de consumo">
    <h2>Tendencias de consumo</h2>
    @foreach (['daily' => 'Por día', 'weekly' => 'Por semana', 'monthly' => 'Por mes', 'areas' => 'Por área'] as $key => $heading)
    <details name="consumption-trends" @if ($key === 'daily') open @endif>
        <summary>{{ $heading }}</summary>
        @include('prototype.consumption-chart', [
            'chartLabel' => $heading,
            'rows' => collect($summary[$key])->map(fn ($value, $label) => [
                'label' => $key === 'daily' || $key === 'weekly' ? substr($label, 5) : $label,
                'current' => $key === 'monthly' && $label === $summary['comparison']['period'] && $label !== $summary['period'] && $summary['comparison']['total'] === null ? null : $value,
            ])->values(),
            'series' => ['current' => 'Consumo'],
        ])
    </details>
    @endforeach
</section>
</div>
