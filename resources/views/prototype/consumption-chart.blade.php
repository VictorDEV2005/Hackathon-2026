@php
    $values = collect($rows)->flatMap(fn ($row) => collect($series)->keys()->map(fn ($key) => $row[$key] ?? null))->filter(fn ($value) => $value !== null);
    $maximum = max(1, $values->max() ?? 0);
    $step = 10 ** floor(log10($maximum / 4));
    $ceiling = ceil($maximum / (4 * $step)) * 4 * $step;
@endphp

@if ($values->isEmpty())
    <p class="chart-empty">Sin lecturas de consumo en este periodo.</p>
@else
    <figure class="consumption-chart" aria-label="{{ $chartLabel }}">
        <figcaption class="chart-caption">
            <span>Consumo en m³</span>
            @if (count($series) > 1)
                <span class="chart-legend">
                    @foreach ($series as $key => $label)
                        <span class="chart-series-{{ $key }}">{{ $label }}</span>
                    @endforeach
                </span>
            @endif
        </figcaption>
        <div class="chart-scroll" role="region" aria-label="{{ $chartLabel }}" tabindex="0">
            <div class="chart-layout">
                <div class="chart-scale" aria-hidden="true">
                    @foreach ([1, .75, .5, .25, 0] as $fraction)
                        <span>{{ rtrim(rtrim(number_format($ceiling * $fraction, 2, '.', ''), '0'), '.') }}</span>
                    @endforeach
                </div>
                <div class="chart-groups">
                    @foreach ($rows as $row)
                        <div class="chart-group">
                            <div class="chart-columns">
                                @foreach ($series as $key => $label)
                                    @php
                                        $value = $row[$key] ?? null;
                                        $description = $row['label'].' · '.$label.' · '.($value === null ? 'Sin datos' : number_format($value, 2).' m³');
                                    @endphp
                                    <span @class(['chart-bar', 'chart-series-'.$key, 'chart-bar-missing' => $value === null])
                                        style="--bar-height: {{ 100 * ($value ?? 0) / $ceiling }}%"
                                        title="{{ $description }}" role="img" aria-label="{{ $description }}"></span>
                                @endforeach
                            </div>
                            <span class="chart-category" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </figure>
@endif
