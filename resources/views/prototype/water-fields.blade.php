@foreach ($fields as $field)
    @php([$name, $label, $type, $value, $options] = array_pad($field, 5, null))
    @if ($type === 'hidden')
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @else
        <label>{{ $label }}
            @if ($type === 'select' || $type === 'multiple')
                <select name="{{ $name }}{{ $type === 'multiple' ? '[]' : '' }}" @if ($type === 'multiple') multiple @endif>
                    @foreach ($options as $key => $option)
                        <option value="{{ $key }}" @selected(in_array((string) $key, array_map('strval', (array) $value), true))>{{ $option }}</option>
                    @endforeach
                </select>
            @elseif ($type === 'textarea')
                <textarea name="{{ $name }}">{{ $value }}</textarea>
            @else
                <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
                    @if ($type === 'number') step="any" @endif @if ($type === 'file') accept=".png,.jpg,.jpeg,.pdf" @endif>
            @endif
        </label>
    @endif
@endforeach
