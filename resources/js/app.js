import './bootstrap';

const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const notificationToggle = document.querySelector('[data-notification-toggle]');
const notificationPanel = document.querySelector('#notification-panel');
const notificationCount = document.querySelector('[data-notification-count]');
const contextNotice = document.querySelector('[data-context-notice]');
const demoAnnouncer = document.querySelector('[data-demo-announcer]');

if (window.matchMedia('(max-width: 760px)').matches) {
    sidebarToggle?.setAttribute('aria-expanded', 'false');
    sidebarToggle?.setAttribute('aria-label', 'Abrir navegación');
}

sidebarToggle?.addEventListener('click', () => {
    const isMobile = window.matchMedia('(max-width: 760px)').matches;

    if (isMobile) {
        const isOpen = document.body.classList.toggle('navigation-open');
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        sidebarToggle.setAttribute('aria-label', isOpen ? 'Cerrar navegación' : 'Abrir navegación');
        return;
    }

    const isCollapsed = document.body.classList.toggle('navigation-collapsed');
    sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
    sidebarToggle.setAttribute('aria-label', isCollapsed ? 'Expandir navegación' : 'Contraer navegación');
});

const closeNotifications = () => {
    if (!notificationPanel || !notificationToggle) return;

    notificationPanel.hidden = true;
    notificationToggle.setAttribute('aria-expanded', 'false');
};

notificationToggle?.addEventListener('click', () => {
    if (!notificationPanel) return;

    const isOpen = notificationPanel.hidden;
    notificationPanel.hidden = !isOpen;
    notificationToggle.setAttribute('aria-expanded', String(isOpen));
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || event.target.closest('.notification-wrap')) return;
    closeNotifications();
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    closeNotifications();

    if (document.body.classList.contains('navigation-open')) {
        document.body.classList.remove('navigation-open');
        sidebarToggle?.setAttribute('aria-expanded', 'false');
        sidebarToggle?.setAttribute('aria-label', 'Abrir navegación');
    }
});

document.querySelector('[data-mark-read]')?.addEventListener('click', () => {
    document.querySelectorAll('.notification-item.unread').forEach((item) => {
        item.classList.remove('unread');
    });

    if (notificationCount) notificationCount.hidden = true;
    notificationToggle?.setAttribute('aria-label', 'Abrir notificaciones, ninguna sin leer');
});

document.querySelectorAll('[data-context-selector]').forEach((selector) => {
    selector.addEventListener('change', () => {
        if (!contextNotice || !(selector instanceof HTMLSelectElement)) return;

        contextNotice.textContent = `${selector.options[selector.selectedIndex].text} seleccionado. El cambio es solo visual; se muestran datos ficticios.`;
    });
});

document.querySelectorAll('[data-demo-action]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!demoAnnouncer || !(button instanceof HTMLButtonElement)) return;

        demoAnnouncer.textContent = button.dataset.demoAction ?? 'Acción de demostración completada.';
    });
});

// Medidores · diálogo "Registrar lectura"
const readingDialog = document.querySelector('#reading-dialog');

if (readingDialog instanceof HTMLDialogElement) {
    const form = readingDialog.querySelector('[data-reading-form]');
    const meterSelect = readingDialog.querySelector('[data-reading-meter]');
    const dateField = readingDialog.querySelector('#reading-date');
    const facilityField = readingDialog.querySelector('[data-reading-facility]');
    const previousField = readingDialog.querySelector('[data-reading-previous]');
    const valueField = readingDialog.querySelector('[data-reading-value]');
    const consumptionField = readingDialog.querySelector('[data-reading-consumption]');
    const interpretedLabel = readingDialog.querySelector('[data-reading-interpreted]');
    const submitButton = readingDialog.querySelector('[data-reading-submit]');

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

        if (current === null) consumptionField.value = '—';
        else if (previous === null) consumptionField.value = 'Línea base (sin consumo)';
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
        else if (previous !== null && current < previous) {
            errors.value = `La lectura (${format(current)} ${unit}) es menor a la anterior (${format(previous)} ${unit}). Revisa si hubo reinicio, sustitución o error de captura.`;
        }

        const file = form.elements.evidence.files[0];
        if (file && file.size > 5 * 1024 * 1024) errors.evidence = 'La imagen no puede pesar más de 5 MB.';

        ['meter', 'read_at', 'value', 'evidence'].forEach((name) => setError(name, errors[name] ?? ''));

        return errors;
    };

    meterSelect.addEventListener('change', () => { setError('meter', ''); setError('value', ''); refreshReading(); });
    valueField.addEventListener('input', () => { setError('value', ''); refreshReading(); });
    dateField.addEventListener('input', () => setError('read_at', ''));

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
            if (button.dataset.readingOpen) meterSelect.value = button.dataset.readingOpen;
            refreshReading();
            readingDialog.showModal();
            valueField.focus();
        });
    });

    readingDialog.querySelector('[data-reading-close]')?.addEventListener('click', () => readingDialog.close());

    refreshReading();

    if (readingDialog.dataset.openOnLoad === '1') readingDialog.showModal();
}
