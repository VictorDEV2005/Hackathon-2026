@props(['values' => [], 'label' => 'Gráfica', 'unit' => ''])
@php
    // $values: [día => valor]. Se muestra como % del máximo del periodo.
    $max = max(array_merge([0], array_values($values)));
    $days = array_keys($values);
    $count = count($days);
    $left = 40; $right = 590; $top = 10; $bottom = 150;
    $points = [];
    foreach (array_values($values) as $i => $value) {
        $x = $left + ($count > 1 ? $i / ($count - 1) : 0) * ($right - $left);
        $pct = $max > 0 ? $value / $max * 100 : 0;
        $y = $bottom - $pct / 100 * ($bottom - $top);
        $points[] = round($x, 1).','.round($y, 1);
    }
    $ticks = array_values(array_unique(array_filter([1, 7, 14, 21, end($days) ?: null])));
@endphp
<svg class="line-chart" viewBox="0 0 620 180" role="img" aria-label="{{ $label }}">
    @foreach ([25, 50, 75, 100] as $tick)
        @php($gy = $bottom - $tick / 100 * ($bottom - $top))
        <line x1="{{ $left }}" x2="{{ $right }}" y1="{{ $gy }}" y2="{{ $gy }}" class="grid"/>
        <text x="{{ $left - 8 }}" y="{{ $gy + 3 }}" text-anchor="end">{{ $tick }} %</text>
    @endforeach
    @if ($count > 1)
        <polyline points="{{ implode(' ', $points) }}" class="series"/>
    @endif
    @foreach ($ticks as $day)
        @php($tx = $left + (array_search($day, $days) / max($count - 1, 1)) * ($right - $left))
        @if (in_array($day, $days, true))
            <text x="{{ $tx }}" y="170" text-anchor="middle">{{ $day }}</text>
        @endif
    @endforeach
</svg>
<table class="sr-only">
    <caption>{{ $label }} (datos por día)</caption>
    <thead><tr><th scope="col">Día</th><th scope="col">Valor {{ $unit }}</th></tr></thead>
    <tbody>
        @foreach ($values as $day => $value)
            <tr><td>{{ $day }}</td><td>{{ number_format($value, 0, ",", ".") }}</td></tr>
        @endforeach
    </tbody>
</table>
