<section class="panel survey-viewer" data-survey-viewer aria-label="Visor HidroMap 3D">
    <header class="survey-viewer-heading">
        <div>
            <h2>{{ $context['facilities'][$surveyModel->facility_id]->name }}</h2>
            <p>Arrastra para girar el modelo. Usa la rueda o pellizca para acercarte.</p>
        </div>
        <div class="survey-viewer-controls">
            <button class="button" type="button" data-orbit="25deg 55deg auto" disabled>Restablecer vista</button>
            <button class="button" type="button" data-orbit="0deg 0deg auto" disabled>Vista superior</button>
        </div>
    </header>
    <div class="survey-viewer-stage">
        <model-viewer
            src="{{ route('survey-model.show', $surveyModel->facility_id, false) }}"
            alt="Modelo tridimensional de la presa"
            camera-controls
            camera-orbit="25deg 55deg auto"
            environment-image="neutral"
            touch-action="pan-y"
            loading="eager"
            interaction-prompt="none">
        </model-viewer>
        <div class="survey-viewer-feedback" data-survey-feedback>
            <p role="status" data-survey-status>Cargando modelo 3D…</p>
            <progress max="1" data-survey-progress aria-label="Carga del modelo"></progress>
            <noscript>Activa JavaScript para abrir el visor 3D.</noscript>
        </div>
    </div>
</section>
