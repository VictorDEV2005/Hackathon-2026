@if (session('environmental_status'))
    <div class="env-callout env-flash" role="status">{{ session('environmental_status') }}</div>
@endif
@if (isset($errors) && $errors->any())
    <div class="env-callout warning env-flash" role="alert">
        <strong>No se pudo guardar:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@if ($env['source'] === 'demo')
    <div class="env-callout env-flash">Datos de demostración: todavía no hay puntos de descarga en la base de datos. Los formularios solo simulan el guardado.</div>
@endif
