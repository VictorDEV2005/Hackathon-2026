@php
    ['reading' => $reading, 'meter' => $meter, 'previous' => $previous] = $registered;
    $unit = $meter->unit === 'm3' ? 'm³' : $meter->unit;
    $zone = $context['organization']->timezone;
    $local = fn ($value) => \Carbon\CarbonImmutable::parse($value)->setTimezone($zone)->format('d/m/Y H:i');
    $reasons = ['initial' => 'Lectura inicial', 'reset' => 'Reinicio del medidor', 'replacement' => 'Sustitución del medidor'];
    $filters = ['installation' => $context['facility'], 'month' => $context['start']->format('Y-m')];
@endphp
<section class="panel" aria-labelledby="reading-registered">
    <h2 id="reading-registered">Lectura registrada</h2>
    <p>La lectura de {{ $meter->code }} · {{ $meter->name }} se guardó correctamente.</p>
    <dl class="water-reading-summary">
        <dt>Instalación y área</dt><dd>{{ $registered['facility'] }} · {{ $registered['area'] ?? 'Sin área' }}</dd>
        <dt>Fecha y hora ({{ $zone }})</dt><dd>{{ $local($reading->read_at) }}</dd>
        <dt>Lectura anterior</dt><dd>{{ $previous ? $previous->reading_value.' '.$unit : 'Sin lectura anterior' }}</dd>
        <dt>Lectura registrada</dt><dd>{{ $reading->reading_value }} {{ $unit }}</dd>
        <dt>Consumo calculado</dt>
        <dd>
            @if ($reading->is_baseline)
                Sin consumo: {{ mb_strtolower($reasons[$reading->baseline_reason] ?? 'nueva línea base') }}.
            @else
                {{ number_format((float) $reading->consumption_m3, 2) }} m³
            @endif
        </dd>
        @if ($reading->notes) <dt>Observaciones</dt><dd>{{ $reading->notes }}</dd> @endif
        @if ($registered['author']) <dt>Registrada por</dt><dd>{{ $registered['author'] }}</dd> @endif
        @if ($reading->evidence_path)
            <dt>Evidencia</dt><dd><a class="text-link" href="{{ route('water.evidence', ['reading', $reading->id]) }}">Descargar</a></dd>
        @endif
    </dl>
    <p>
        <a class="button button-primary" href="{{ route('prototype.show', ['section' => 'consumo', ...$filters]) }}#capturar-lectura">Registrar otra lectura</a>
        <a class="text-link" href="{{ route('prototype.show', ['section' => 'medidores', 'meter' => $meter->id, ...$filters]) }}">Ver historial del medidor</a> ·
        <a class="text-link" href="{{ route('prototype.show', ['section' => 'dashboard', ...$filters]) }}">Ir al dashboard</a>
    </p>
</section>
