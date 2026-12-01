{{-- Modal "Registrar lectura". Requiere $dialogOptions: lista de arreglos (code, facility, area, unit, previous) de Meter::dialogOptions(). --}}
@if ($dialogOptions->isNotEmpty())
    @php($localNow = \App\Support\Format::local(now()))
    <dialog class="reading-dialog" id="reading-dialog" aria-labelledby="reading-title" data-open-on-load="{{ $errors->any() && old('meter') !== null ? '1' : '0' }}">
        <form method="POST" action="{{ route('readings.store') }}" enctype="multipart/form-data" novalidate data-reading-form>
            @csrf
            <h2 id="reading-title">Registrar lectura</h2>
            <p class="field-hint"><span class="required" aria-hidden="true">*</span> Campo obligatorio</p>

            @if ($errors->any() && old('meter') !== null)
                <p class="form-alert" role="alert">Revisa los campos marcados antes de confirmar la lectura.</p>
            @endif

            <label for="reading-facility">Instalación</label>
            <input id="reading-facility" type="text" readonly data-reading-facility>

            <label for="reading-meter">Área y medidor <span class="required" aria-hidden="true">*</span></label>
            <select id="reading-meter" name="meter" required aria-required="true" aria-describedby="reading-meter-error" data-reading-meter @class(['has-error' => $errors->has('meter')])>
                @foreach ($dialogOptions as $option)
                    <option value="{{ $option['code'] }}"
                        data-facility="{{ $option['facility'] }}"
                        data-previous="{{ $option['previous'] }}"
                        data-previous-label="{{ $option['previous'] !== null ? \App\Models\MeterReading::format($option['previous']).' '.$option['unit'] : 'Sin lecturas (línea base)' }}"
                        data-unit="{{ $option['unit'] }}"
                        @selected(old('meter') === $option['code'])>
                        {{ $option['area'] ?? 'Sin área' }} · {{ $option['code'] }}
                    </option>
                @endforeach
            </select>
            <p class="field-error" id="reading-meter-error" data-error-for="meter">{{ $errors->first('meter') }}</p>

            <label for="reading-date">Fecha y hora <span class="required" aria-hidden="true">*</span></label>
            <input id="reading-date" name="read_at" type="datetime-local" required aria-required="true" aria-describedby="reading-date-error"
                value="{{ old('read_at') ? \App\Support\Format::local(\Carbon\CarbonImmutable::parse(old('read_at'), 'UTC'))->format('Y-m-d\TH:i') : $localNow->format('Y-m-d\TH:i') }}"
                max="{{ $localNow->format('Y-m-d\TH:i') }}" @class(['has-error' => $errors->has('read_at')])>
            <p class="field-error" id="reading-date-error" data-error-for="read_at">{{ $errors->first('read_at') }}</p>

            <label for="reading-previous">Lectura anterior</label>
            <input id="reading-previous" type="text" readonly data-reading-previous>

            <label for="reading-value">Lectura actual (m³) <span class="required" aria-hidden="true">*</span></label>
            <input id="reading-value" name="value" type="text" inputmode="decimal" autocomplete="off" placeholder="Ej. 4.885" required aria-required="true"
                aria-describedby="reading-value-hint reading-value-error" value="{{ old('value') }}" data-reading-value @class(['has-error' => $errors->has('value')])>
            <p class="field-hint" id="reading-value-hint">Total que marca el medidor, en m³. Punto para miles (4.885) y coma para decimales (4.885,5). <strong data-reading-interpreted></strong></p>
            <p class="field-error" id="reading-value-error" data-error-for="value">{{ $errors->first('value') }}</p>

            <label class="check-row" for="reading-baseline">
                <input id="reading-baseline" name="baseline" type="checkbox" value="1" @checked(old('baseline')) data-reading-baseline>
                <span>Nueva línea base (reinicio o sustitución del medidor)</span>
            </label>
            <p class="field-hint">Úsalo solo si el medidor se reinició o se cambió: la lectura no genera consumo y no se compara con la anterior.</p>

            <label for="reading-notes">Observaciones <span class="required" aria-hidden="true" data-notes-required hidden>*</span></label>
            <textarea id="reading-notes" name="notes" rows="2" maxlength="1000" aria-describedby="reading-notes-error">{{ old('notes') }}</textarea>
            <p class="field-error" id="reading-notes-error" data-error-for="notes">{{ $errors->first('notes') }}</p>

            <label for="reading-evidence">Evidencia (fotografía opcional, máx. 5 MB)</label>
            <input id="reading-evidence" name="evidence" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="reading-evidence-error">
            <p class="field-error" id="reading-evidence-error" data-error-for="evidence">{{ $errors->first('evidence') }}</p>

            <label for="reading-consumption">Consumo calculado</label>
            <input id="reading-consumption" type="text" readonly value="—" data-reading-consumption>

            <div class="dialog-actions">
                <button class="button" type="button" data-reading-close>Cancelar</button>
                <button class="button button-primary" type="submit" data-reading-submit>Confirmar lectura</button>
            </div>
        </form>
    </dialog>
@endif
