@foreach ($fields as $field)
    @php([$name, $label, $type, $value, $options, $required] = array_pad($field, 6, null))
    @if ($type === 'hidden')
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @else
        <label>{{ $label }}@if ($required) <span aria-hidden="true">*</span>@endif
            @if ($type === 'select' || $type === 'multiple')
                <select name="{{ $name }}{{ $type === 'multiple' ? '[]' : '' }}" @if ($type === 'multiple') multiple @endif @required($required)>
                    @foreach ($options as $key => $option)
                        <option value="{{ $key }}" @selected(in_array((string) $key, array_map('strval', (array) $value), true))>{{ $option }}</option>
                    @endforeach
                </select>
            @elseif ($type === 'textarea')
                <textarea name="{{ $name }}" @required($required)>{{ $value }}</textarea>
            @elseif ($type === 'decimal')
                <input name="{{ $name }}" type="text" inputmode="decimal" autocomplete="off" value="{{ $value }}" @required($required)
                    placeholder="Ej. 4.866 o 4.885,5">
            @else
                <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @required($required)
                    @if ($type === 'number') step="any" @endif @if ($type === 'file') accept=".png,.jpg,.jpeg,.pdf" @endif>
            @endif
        </label>
    @endif
@endforeach
@if (collect($fields)->contains(fn ($field) => ($field[5] ?? false)))
    <p><small>* Campo obligatorio</small></p>
@endif
