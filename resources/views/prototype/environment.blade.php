<div class="environment-workspace" data-environment="{{ $page['slug'] }}" data-endpoint="{{ route('environment.data') }}" data-csrf="{{ csrf_token() }}">
    <nav aria-label="Flujos ambientales" class="environment-nav">
        @foreach (['aguas-residuales' => 'Descargas y mediciones', 'cumplimiento' => 'Matriz y criterios', 'laboratorios' => 'Laboratorios y estudios'] as $slug => $label)
            <a class="text-link" href="{{ route('prototype.show', $slug) }}" @if ($page['slug'] === $slug) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @guest
        <p><a class="text-link" href="{{ route('login') }}">Inicia sesión</a> para consultar y registrar datos ambientales.</p>
    @else
        <form action="{{ route('environment.logout') }}" method="post">
            @csrf
            <button class="button">Cerrar sesión</button>
        </form>
    @endguest
    <p role="status" data-environment-status></p>
    @if ($page['slug'] === 'cumplimiento')
        <section class="panel" data-matrix-filters aria-labelledby="matrix-filter-heading" hidden>
            <h2 id="matrix-filter-heading">Filtrar evaluación</h2>
            <div class="matrix-filters">
                <label>Punto de descarga <select name="matrix_point"></select></label>
                <label>Parámetro <select name="matrix_parameter"></select></label>
                <label>Estado <select name="matrix_state"></select></label>
            </div>
            <p class="matrix-count" data-matrix-count role="status"></p>
        </section>
    @endif
    <div data-environment-results></div>

    @auth
    @if ($page['slug'] === 'aguas-residuales')
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'point'))
            <details class="panel">
                <summary>Registrar o editar punto de descarga</summary>
                <form action="{{ route('environment.store', 'point') }}" method="post" enctype="multipart/form-data" data-environment-form="point">
                    @csrf
                    <label>Punto existente<select name="id" data-existing-point></select></label>
                    <label>Instalación<select name="installation" required></select></label>
                    <label>Nombre<input name="name" required maxlength="100"></label>
                    <label>Destino<input name="destination" required maxlength="100"></label>
                    <label>Volumen descargado (m³)<input name="volume" type="number" required min="0" step="any"></label>
                    <fieldset><legend>Parámetros aplicables</legend><div data-parameter-checks></div></fieldset>
                    <button class="button">Guardar punto</button>
                </form>
            </details>
        @endif
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'sampling'))
            <details class="panel">
                <summary>Programar muestreo</summary>
                <form action="{{ route('environment.store', 'sampling') }}" method="post" enctype="multipart/form-data" data-environment-form="sampling">
                    @csrf
                    <label>Punto de descarga<select name="point" required></select></label>
                    <label>Fecha programada<input name="date" type="date" required></label>
                    <button class="button">Agregar al calendario</button>
                </form>
            </details>
        @endif
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'measurement'))
            <details class="panel" id="registrar-medicion" @if (request()->query('capture') === 'quality') open @endif>
                <summary>Registrar medición</summary>
                <form action="{{ route('environment.store', 'measurement') }}" method="post" enctype="multipart/form-data" data-environment-form="measurement">
                    @csrf
                    <label>Punto de descarga<select name="point" required></select></label>
                    <label>Fecha de muestreo<input name="date" type="date" required></label>
                    <label>Parámetro<select name="parameter" required></select></label>
                    <label>Valor<input name="value" type="number" step="any" required></label>
                    <label>Unidad<select name="unit" required></select></label>
                    <label>Método<input name="method" required maxlength="100"></label>
                    <label>Volumen de la muestra en m³ (opcional)<input name="volume" type="number" min="0" step="0.000001"></label>
                    <label>Laboratorio o responsable<input name="source" required maxlength="100"></label>
                    <label>Evidencia<input name="evidence" type="file" accept=".pdf,.jpg,.jpeg,.png"></label>
                    <label>Observaciones<textarea name="notes" maxlength="500"></textarea></label>
                    <button class="button">Registrar resultado</button>
                </form>
            </details>
        @endif
    @elseif ($page['slug'] === 'cumplimiento')
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'criterion'))
            <details class="panel">
                <summary>Configurar criterio ambiental</summary>
                <form action="{{ route('environment.store', 'criterion') }}" method="post" enctype="multipart/form-data" data-environment-form="criterion">
                    @csrf
                    <label>Punto de descarga<select name="point" required></select></label>
                    <label>Parámetro<select name="parameter" required></select></label>
                    <label>Inicio de vigencia<input name="from" type="date" required></label>
                    <label>Fin de vigencia (opcional)<input name="until" type="date"></label>
                    <label>Referencia<input name="reference" required maxlength="200"></label>
                    <label>Versión<input name="version" required maxlength="60"></label>
                    <label><input name="exempt" value="1" type="checkbox"> Determinar «No aplica»</label>
                    <label>Límite inferior (opcional)<input name="min" type="number" step="any"></label>
                    <label>Límite superior (opcional)<input name="max" type="number" step="any"></label>
                    <label>Banda de proximidad (en la unidad del parámetro)<input name="band" type="number" min="0" step="any" value="0" required></label>
                    <button class="button">Guardar criterio</button>
                </form>
            </details>
        @endif
    @else
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'laboratory'))
            <details class="panel">
                <summary>Agregar laboratorio</summary>
                <form action="{{ route('environment.store', 'laboratory') }}" method="post" enctype="multipart/form-data" data-environment-form="laboratory">
                    @csrf
                    <label>Nombre<input name="name" required maxlength="100"></label>
                    <label>Acreditación o folio<input name="accreditation" required maxlength="100"></label>
                    <label>Vigencia hasta<input name="until" type="date" required></label>
                    <label>Alcance y análisis<input name="scope" required maxlength="200"></label>
                    <label>Constancia<input name="certificate" type="file" accept=".pdf"></label>
                    <button class="button">Guardar laboratorio</button>
                </form>
            </details>
        @endif
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'study'))
            <details class="panel">
                <summary>Solicitar estudio</summary>
                <form action="{{ route('environment.store', 'study') }}" method="post" enctype="multipart/form-data" data-environment-form="study">
                    @csrf
                    <label>Punto de descarga<select name="point" required></select></label>
                    <label>Laboratorio<select name="laboratory" required></select></label>
                    <label>Fecha programada<input name="date" type="date" required></label>
                    <label>Análisis solicitado<input name="analysis" required maxlength="150"></label>
                    <button class="button">Registrar solicitud</button>
                </form>
            </details>
        @endif
        @if ($environmentalPolicy->allowsWrite($navigationMembership, 'report'))
            <details class="panel">
                <summary>Adjuntar informe</summary>
                <form action="{{ route('environment.store', 'report') }}" method="post" enctype="multipart/form-data" data-environment-form="report">
                    @csrf
                    <label>Estudio<select name="study" required></select></label>
                    <label>Informe (PDF)<input name="report" type="file" accept=".pdf" required></label>
                    <button class="button">Adjuntar informe</button>
                </form>
            </details>
        @endif
    @endif
    @endauth
</div>
