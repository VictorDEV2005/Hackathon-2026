@php
    $activeCriteria = collect($env['criteria'])
        ->filter(fn ($criterion) => $criterion['active'] ?? true)
        ->groupBy('point')
        ->map(fn ($criteria) => $criteria->keyBy('parameter'));
    $formConfig = [
        'states' => $env['states'],
        'points' => collect($env['points'])->map(fn ($point, $id) => [
            'parameters' => collect($point['parameters'])->mapWithKeys(fn ($key) => [
                $key => [
                    'label' => $env['parameters'][$key]['label'] ?? $key,
                    'unit' => $env['parameters'][$key]['unit'] ?? '',
                    'criterion' => $activeCriteria->get($id)?->get($key),
                ],
            ]),
        ]),
    ];
    $demo = $env['source'] === 'demo';
@endphp

<dialog class="env-dialog" id="dialog-registrar-medicion" aria-labelledby="registrar-medicion-title">
    <form class="env-form" method="POST" action="{{ route('environmental.measurements.store') }}" enctype="multipart/form-data"
        data-measurement-form data-config="{{ json_encode($formConfig) }}"
        @if ($demo) data-demo-form="Medición simulada: conecta la base de datos para guardarla." @endif>
        @csrf
        <div class="env-dialog-heading">
            <div>
                <h2 id="registrar-medicion-title">Registrar medición</h2>
                <p>El resultado se compara con el criterio vigente del punto.</p>
            </div>
            <button class="icon-button" type="button" aria-label="Cerrar" data-dialog-close>✕</button>
        </div>

        <div class="env-form-grid">
            <label class="env-field">
                <span>Punto de descarga</span>
                <select name="discharge_point_id" required data-measurement-point>
                    @foreach ($env['points'] as $id => $point)
                        <option value="{{ $id }}" @selected(old('discharge_point_id') == $id)>{{ $point['code'] }} · {{ $point['name'] }} · {{ $point['installation'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Fecha de muestreo</span>
                <input type="date" name="sampled_at" value="{{ old('sampled_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            </label>
            <label class="env-field">
                <span>Parámetro</span>
                <select name="parameter_code" required data-measurement-parameter></select>
            </label>
            <div class="env-field-pair">
                <label class="env-field">
                    <span>Valor</span>
                    <input type="number" step="any" name="measured_value" value="{{ old('measured_value') }}" inputmode="decimal" placeholder="Ej. 148" required data-measurement-value>
                </label>
                <label class="env-field">
                    <span>Unidad</span>
                    <select name="unit" required data-measurement-unit>
                        @foreach ($env['units'] as $unit)
                            <option value="{{ $unit }}">{{ $unit }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="env-field">
                <span>Método</span>
                <select name="analysis_method">
                    @foreach ($env['methods'] as $method)
                        <option>{{ $method }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field">
                <span>Laboratorio</span>
                <select name="laboratory_id">
                    <option value="">Muestreo interno</option>
                    @foreach ($env['laboratories'] as $laboratory)
                        <option value="{{ $laboratory['id'] }}">{{ $laboratory['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="env-field env-field-wide">
                <span>Responsable del muestreo</span>
                <input type="text" name="source_name" value="{{ old('source_name') }}" maxlength="150" placeholder="Nombre de quien tomó la muestra">
            </label>
            <label class="env-field env-field-wide">
                <span>Evidencia (informe, foto o registro)</span>
                <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png">
            </label>
            <label class="env-field env-field-wide">
                <span>Observaciones</span>
                <textarea name="notes" rows="2" placeholder="Condiciones del muestreo, incidencias, etc.">{{ old('notes') }}</textarea>
            </label>
        </div>

        <p class="env-criterion-hint" data-measurement-hint></p>
        <div class="env-callout warning" role="alert" data-measurement-unit-warning hidden></div>
        <div class="env-callout" role="status" aria-live="polite" data-measurement-result hidden></div>
        <div class="env-callout" role="status" aria-live="polite" data-demo-form-result hidden></div>

        <div class="env-dialog-actions">
            <button class="env-button secondary" type="button" data-dialog-close>Cancelar</button>
            <button class="env-button" type="submit">Guardar medición</button>
        </div>
    </form>
</dialog>
