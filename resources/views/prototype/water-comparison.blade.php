<section class="panel">
    <h2>Comparar periodos</h2>
    <form method="get" action="{{ route('prototype.show', 'dashboard') }}">
        <input type="hidden" name="installation" value="{{ $filters['installation'] ?? 'company' }}">
        <input type="hidden" name="month" value="{{ $filters['month'] }}">
        <label>Periodo de comparación
            <input name="compare_period" type="month" value="{{ $summary['comparison']['period'] }}" required>
        </label>
        <button class="button">Comparar</button>
    </form>
    <p>{{ $summary['period'] }} · {{ number_format($summary['consumption'], 2) }} m³</p>
    <p>{{ $summary['comparison']['period'] }} · {{ $summary['comparison']['total'] === null ? 'Sin datos' : number_format($summary['comparison']['total'], 2).' m³' }}</p>
    @foreach (['daily' => 'Por día del mes', 'weekly' => 'Por bloques de siete días'] as $key => $label)
        <details class="water-comparison-period" name="consumption-comparison" @if ($key === 'daily') open @endif>
            <summary>{{ $label }}</summary>
            @include('prototype.consumption-chart', [
                'chartLabel' => $label,
                'rows' => $summary['comparison'][$key],
                'series' => ['current' => $summary['period'], 'comparison' => $summary['comparison']['period']],
            ])
            <details class="chart-table">
                <summary>Ver valores exactos</summary>
                <div class="environment-table-scroll">
                <table class="data-table">
                    <thead><tr><th scope="col">Intervalo</th><th scope="col">{{ $summary['period'] }}</th><th scope="col">{{ $summary['comparison']['period'] }}</th></tr></thead>
                    <tbody>
                        @forelse ($summary['comparison'][$key] as $row)
                            <tr>
                                <th scope="row">{{ $row['label'] }}</th>
                                <td>{{ $row['current'] === null ? 'Sin datos' : number_format($row['current'], 2) }}</td>
                                <td>{{ $row['comparison'] === null ? 'Sin datos' : number_format($row['comparison'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin datos en los periodos seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </details>
        </details>
    @endforeach
</section>
