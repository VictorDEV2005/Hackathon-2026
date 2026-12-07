import dracoFallback from 'three/addons/libs/draco/gltf/draco_decoder.js?url';
import dracoWasm from 'three/addons/libs/draco/gltf/draco_decoder.wasm?url';
import dracoWrapper from 'three/addons/libs/draco/gltf/draco_wasm_wrapper.js?url';

const panel = document.querySelector('[data-survey-viewer]');

if (panel) {
    const viewer = panel.querySelector('model-viewer');
    const feedback = panel.querySelector('[data-survey-feedback]');
    const status = panel.querySelector('[data-survey-status]');
    const progress = panel.querySelector('[data-survey-progress]');
    const controls = panel.querySelectorAll('[data-orbit]');

    const showError = () => {
        status.textContent = 'No se pudo abrir el modelo. Recarga la página o revisa si tu navegador tiene WebGL habilitado.';
        progress.hidden = true;
    };

    viewer.addEventListener('progress', ({ detail }) => {
        progress.value = detail.totalProgress;
    });
    viewer.addEventListener('load', () => {
        feedback.hidden = true;
        controls.forEach((button) => { button.disabled = false; });
    });
    viewer.addEventListener('error', showError);

    controls.forEach((button) => {
        button.addEventListener('click', () => {
            viewer.cameraTarget = 'auto auto auto';
            viewer.cameraOrbit = button.dataset.orbit;
        });
    });

    const decoderFiles = [dracoWrapper, dracoWasm, dracoFallback].map((path) => new URL(path, window.location.href));
    const decoderDirectory = new URL('.', decoderFiles[0]).href;
    if (decoderFiles.every((url) => new URL('.', url).href === decoderDirectory)) {
        window.ModelViewerElement ??= {};
        window.ModelViewerElement.dracoDecoderLocation = decoderDirectory;
        import('@google/model-viewer').catch(showError);
    } else {
        showError();
    }
}

