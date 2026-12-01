@extends('layouts.hydromap')

@section('title', $meter->exists ? 'Editar '.$meter->code : 'Nuevo medidor')

@section('content')
    @php($editing = $meter->exists)
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $editing ? 'Editar '.$meter->code : 'Nuevo medidor' }}</h1>
            <p class="intro">{{ $editing ? 'Actualiza los datos y el estado del medidor.' : 'Registra un medidor acumulativo de captura manual.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash-message is-error" role="alert">Revisa los campos marcados antes de guardar.</div>
    @endif

    <section class="panel form-panel">
        <form method="POST" action="{{ $editing ? route('meters.update', $meter) : route('meters.store') }}" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <p class="field-hint"><span class="required" aria-hidden="true">*</span> Campo obligatorio</p>

            <label for="meter-code">Identificador <span class="required" aria-hidden="true">*</span></label>
            <input id="meter-code" name="code" type="text" maxlength="20" required aria-required="true" placeholder="MED-001" value="{{ old('code', $meter->code) }}" @class(['has-error' => $errors->has('code')]) aria-describedby="meter-code-error">
            <p class="field-error" id="meter-code-error">{{ $errors->first('code') }}</p>

            <label for="meter-name">Nombre <span class="required" aria-hidden="true">*</span></label>
            <input id="meter-name" name="name" type="text" maxlength="80" required aria-required="true" placeholder="Entrada principal" value="{{ old('name', $meter->name) }}" @class(['has-error' => $errors->has('name')]) aria-describedby="meter-name-error">
            <p class="field-error" id="meter-name-error">{{ $errors->first('name') }}</p>

            <label for="meter-facility">Instalación @unless ($editing)<span class="required" aria-hidden="true">*</span>@endunless</label>
            @if ($editing)
                <input id="meter-facility" type="text" readonly value="{{ $meter->facility->name }}">
                <p class="field-hint">La instalación no se puede cambiar para conservar el historial del medidor.</p>
            @else
                <select id="meter-facility" name="facility_id" required aria-required="true" data-facility-select @class(['has-error' => $errors->has('facility_id')]) aria-describedby="meter-facility-error">
                    <option value="">Selecciona una instalación</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected((string) old('facility_id') === (string) $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
                <p class="field-error" id="meter-facility-error">{{ $errors->first('facility_id') }}</p>
            @endif

            <label for="meter-area">Área</label>
            <select id="meter-area" name="facility_area_id" data-area-select @class(['has-error' => $errors->has('facility_area_id')]) aria-describedby="meter-area-error">
                <option value="">Sin área</option>
                @foreach ($facilities as $facility)
                    @if (! $editing || $facility->id === $meter->facility_id)
                        @foreach ($facility->areas as $area)
                            <option value="{{ $area->id }}" data-facility="{{ $facility->id }}" @selected((string) old('facility_area_id', $meter->facility_area_id) === (string) $area->id)>{{ $area->name }}</option>
                        @endforeach
                    @endif
                @endforeach
            </select>
            <p class="field-error" id="meter-area-error">{{ $errors->first('facility_area_id') }}</p>

            <label for="meter-new-area">O crea un área nueva</label>
            <input id="meter-new-area" name="new_area" type="text" maxlength="60" placeholder="Ej. Riego" value="{{ old('new_area') }}" @class(['has-error' => $errors->has('new_area')]) aria-describedby="meter-new-area-error">
            <p class="field-error" id="meter-new-area-error">{{ $errors->first('new_area') }}</p>

            <label for="meter-status">Estado <span class="required" aria-hidden="true">*</span></label>
            <select id="meter-status" name="status" required aria-required="true" @class(['has-error' => $errors->has('status')]) aria-describedby="meter-status-error">
                <option value="active" @selected(old('status', $meter->status) === 'active')>Activo</option>
                <option value="inactive" @selected(old('status', $meter->status) === 'inactive')>Inactivo (no admite lecturas)</option>
            </select>
            <p class="field-error" id="meter-status-error">{{ $errors->first('status') }}</p>

            <p class="field-hint">Tipo: acumulativo · Unidad: m³ · Captura: manual.</p>

            <div class="form-actions">
                <a class="button" href="{{ $editing ? route('meters.show', $meter) : route('meters.index') }}">Cancelar</a>
                <button class="button button-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear medidor' }}</button>
            </div>
        </form>
    </section>
@endsection
