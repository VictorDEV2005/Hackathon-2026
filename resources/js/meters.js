// Medidores · diálogo "Registrar lectura"
const readingDialog = document.querySelector('#reading-dialog');

if (readingDialog instanceof HTMLDialogElement) {
    const form = readingDialog.querySelector('[data-reading-form]');
    const meterSelect = readingDialog.querySelector('[data-reading-meter]');
    const dateField = readingDialog.querySelector('#reading-date');
    const facilityField = readingDialog.querySelector('[data-reading-facility]');
    const previousField = readingDialog.querySelector('[data-reading-previous]');
    const valueField = readingDialog.querySelector('[data-reading-value]');
    const baselineField = readingDialog.querySelector('[data-reading-baseline]');
    const notesField = readingDialog.querySelector('#reading-notes');
    const notesRequiredMark = readingDialog.querySelector('[data-notes-required]');
    const consumptionField = readingDialog.querySelector('[data-reading-consumption]');
    const interpretedLabel = readingDialog.querySelector('[data-reading-interpreted]');
    const submitButton = readingDialog.querySelector('[data-reading-submit]');
    let opener = null;

    const format = (number) => number.toLocaleString('de-DE', { maximumFractionDigits: 3 });

    // Misma regla que el servidor: "4.866" = 4866 (punto de miles), "4.866,5" = 4866.5, "4885.5" = 4885.5.
    const parseNumber = (input) => {
        let text = input.replace(/[\s ]/g, '');
        if (text === '') return null;
        if (text.includes(',')) text = text.replace(/\./g, '').replace(',', '.');
        else if (/^\d{1,3}(\.\d{3})+$/.test(text)) text = text.replace(/\./g, '');
        return /^\d+(\.\d+)?$/.test(text) ? parseFloat(text) : null;
    };

    const selectedOption = () => meterSelect.options[meterSelect.selectedIndex];
    const previousValue = () => {
        const raw = selectedOption()?.dataset.previous;
        return raw === undefined || raw === '' ? null : parseFloat(raw);
    };

    const setError = (name, message) => {
        const holder = readingDialog.querySelector(`[data-error-for="${name}"]`);
        const field = form.elements[name];
        if (holder) holder.textContent = message;
        if (field) {
            field.classList.toggle('has-error', message !== '');
            field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
        }
    };

    const refreshReading = () => {
        const option = selectedOption();
        const unit = option.dataset.unit;
        const current = parseNumber(valueField.value);
        const previous = previousValue();

        facilityField.value = option.dataset.facility ?? '';
        previousField.value = option.dataset.previousLabel ?? '';
        interpretedLabel.textContent = current === null ? '' : `Se registrará: ${format(current)} ${unit}`;
        notesRequiredMark.hidden = !baselineField.checked;

        if (current === null) consumptionField.value = '—';
        else if (previous === null || baselineField.checked) consumptionField.value = 'Línea base (sin consumo)';
        else if (current < previous) consumptionField.value = 'Lectura menor a la anterior';
        else consumptionField.value = `${format(Math.round((current - previous) * 1000) / 1000)} ${unit}`;
    };

    const validate = () => {
        const errors = {};
        const current = parseNumber(valueField.value);
        const previous = previousValue();
        const unit = selectedOption()?.dataset.unit ?? 'm³';

        if (!meterSelect.value) errors.meter = 'Selecciona el medidor.';

        if (!dateField.value) errors.read_at = 'Indica la fecha y hora de la lectura.';
        else if (dateField.max && dateField.value > dateField.max) errors.read_at = 'La fecha y hora no pueden ser futuras.';

        if (valueField.value.trim() === '') errors.value = 'Ingresa la lectura actual del medidor.';
        else if (current === null) errors.value = 'Escribe un número válido, por ejemplo 4.885 o 4.885,5.';
        else if (!baselineField.checked && previous !== null && current < previous) {
            errors.value = `La lectura (${format(current)} ${unit}) es menor a la anterior (${format(previous)} ${unit}). Si el medidor se reinició o se cambió, marca "Nueva línea base".`;
        }

        if (baselineField.checked && notesField.value.trim() === '') {
            errors.notes = 'Explica el motivo de la nueva línea base (reinicio o sustitución).';
        }

        const file = form.elements.evidence.files[0];
        if (file && file.size > 5 * 1024 * 1024) errors.evidence = 'La imagen no puede pesar más de 5 MB.';

        ['meter', 'read_at', 'value', 'notes', 'evidence'].forEach((name) => setError(name, errors[name] ?? ''));

        return errors;
    };

    meterSelect.addEventListener('change', () => { setError('meter', ''); setError('value', ''); refreshReading(); });
    valueField.addEventListener('input', () => { setError('value', ''); refreshReading(); });
    dateField.addEventListener('input', () => setError('read_at', ''));
    notesField.addEventListener('input', () => setError('notes', ''));
    baselineField.addEventListener('change', () => { setError('value', ''); setError('notes', ''); refreshReading(); });

    form.addEventListener('submit', (event) => {
        const errors = validate();
        const first = Object.keys(errors)[0];

        if (first) {
            event.preventDefault();
            form.elements[first].focus();
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Guardando…';
    });

    document.querySelectorAll('[data-reading-open]').forEach((button) => {
        button.addEventListener('click', () => {
            opener = button;
            if (button.dataset.readingOpen) meterSelect.value = button.dataset.readingOpen;
            refreshReading();
            readingDialog.showModal();
            valueField.focus();
        });
    });

    // Al cerrar (Cancelar o Esc) el foco vuelve al botón que abrió el modal.
    readingDialog.addEventListener('close', () => opener?.focus());
    readingDialog.querySelector('[data-reading-close]')?.addEventListener('click', () => readingDialog.close());

    refreshReading();

    if (readingDialog.dataset.openOnLoad === '1') readingDialog.showModal();
}

// Medidores · formulario de alta/edición: las áreas se filtran por instalación.
const facilitySelect = document.querySelector('[data-facility-select]');
const areaSelect = document.querySelector('[data-area-select]');

if (facilitySelect instanceof HTMLSelectElement && areaSelect instanceof HTMLSelectElement) {
    const filterAreas = () => {
        Array.from(areaSelect.options).forEach((option) => {
            const visible = option.value === '' || option.dataset.facility === facilitySelect.value;
            option.hidden = !visible;
            option.disabled = !visible;
        });

        if (areaSelect.selectedOptions[0]?.disabled) areaSelect.value = '';
    };

    facilitySelect.addEventListener('change', filterAreas);
    filterAreas();
}
