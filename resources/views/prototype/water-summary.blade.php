<section class="metric-grid water-metrics" aria-label="Indicadores de consumo">
    @php
        $kpis = [
            ['label' => 'Consumo del periodo', 'value' => $summary['consumption'], 'unit' => 'm³', 'tone' => 'teal'],
            ['label' => 'Promedio diario', 'value' => $summary['average'], 'unit' => 'm³/día', 'tone' => 'navy'],
            ['label' => 'Costo estimado', 'value' => $summary['cost'], 'unit' => 'MXN', 'tone' => 'amber'],
            ['label' => 'Variación vs. periodo anterior', 'value' => $summary['variation'], 'unit' => '%', 'tone' => ($summary['variation'] !== null && $summary['variation'] > 0) ? 'danger' : 'green'],
            ['label' => 'Meta del periodo', 'value' => $summary['target'], 'unit' => 'm³', 'tone' => 'navy'],
            ['label' => 'Avance de meta', 'value' => $summary['progress'], 'unit' => '%', 'tone' => ($summary['progress'] !== null && $summary['progress'] > 100) ? 'danger' : 'green'],
            ['label' => 'Proyección de cierre', 'value' => $summary['projection'], 'unit' => 'm³', 'tone' => 'teal'],
        ];
    @endphp
    @foreach ($kpis as $kpi)
        <article class="metric-card metric-card-{{ $kpi['tone'] }}">
            <div class="metric-card-head">
                <p>{{ $kpi['label'] }}</p>
                <span class="metric-unit">{{ $kpi['unit'] }}</span>
            </div>
            <strong @class(['metric-unavailable' => $kpi['value'] === null])>{{ $kpi['value'] === null ? 'Sin datos' : number_format($kpi['value'], 2) }}</strong>
            @if ($kpi['label'] === 'Avance de meta' && $kpi['value'] !== null)
                <progress class="metric-progress" max="100" value="{{ min(100, $kpi['value']) }}" aria-label="Avance de la meta"></progress>
                <small class="metric-detail {{ $kpi['value'] > 100 ? 'notice' : 'positive' }}">{{ $kpi['value'] > 100 ? 'Por encima de la meta' : 'Dentro de la meta' }}</small>
            @elseif ($kpi['label'] === 'Variación vs. periodo anterior' && $kpi['value'] !== null)
                <small class="metric-detail {{ $kpi['value'] > 0 ? 'notice' : 'positive' }}">{{ $kpi['value'] > 0 ? 'Aumentó respecto al periodo anterior' : 'Disminuyó respecto al periodo anterior' }}</small>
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
