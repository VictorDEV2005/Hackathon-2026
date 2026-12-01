const announce = (message) => {
    const announcer = document.querySelector('[data-demo-announcer]');
    if (announcer) announcer.textContent = message;
};

const resetForms = (dialog) => {
    dialog.querySelectorAll('form').forEach((form) => {
        form.reset();
        form.querySelectorAll('[data-demo-form-result], [data-measurement-result], [data-measurement-unit-warning]').forEach((element) => {
            element.hidden = true;
        });
        form.querySelector('[data-measurement-point]')?.dispatchEvent(new Event('change'));
    });
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const opener = event.target.closest('[data-dialog-open]');
    if (opener instanceof HTMLElement) {
        const dialog = document.getElementById(opener.dataset.dialogOpen ?? '');
        if (!(dialog instanceof HTMLDialogElement)) return;

        opener.closest('dialog')?.close();
        resetForms(dialog);

        if (opener.dataset.preselectPoint) {
            const pointSelect = dialog.querySelector('[data-measurement-point]');
            if (pointSelect instanceof HTMLSelectElement) {
                pointSelect.value = opener.dataset.preselectPoint;
                pointSelect.dispatchEvent(new Event('change'));
            }
        }

        dialog.showModal();
        return;
    }

    if (event.target.closest('[data-dialog-close]')) {
        event.target.closest('dialog')?.close();
        return;
    }

    if (event.target instanceof HTMLDialogElement) event.target.close();
});

document.querySelectorAll('[data-demo-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!(form instanceof HTMLFormElement) || !form.reportValidity()) return;

        const result = form.querySelector('[data-demo-form-result]');
        const message = form.dataset.demoForm ?? 'Acción simulada.';
        if (result) {
            result.textContent = message;
            result.hidden = false;
        }
        announce(message);
    });
});

const formatLimit = (value) => Number(value).toLocaleString('es-MX', { maximumFractionDigits: 3 });

const classify = (value, criterion) => {
    if (!criterion || Number.isNaN(value)) return 'pending';
    if (criterion.type === 'not_applicable') return 'not_applicable';

    const lower = criterion.min ?? null;
    const upper = criterion.max ?? null;
    const band = Number(criterion.proximity_band ?? 0);

    if ((lower !== null && value < lower) || (upper !== null && value > upper)) return 'outside_limit';
    if (lower !== null && upper !== null) return Math.min(value - lower, upper - value) <= (upper - lower) * band ? 'near_limit' : 'within_limit';
    if (upper !== null) return value >= upper * (1 - band) ? 'near_limit' : 'within_limit';
    return value <= lower * (1 + band) ? 'near_limit' : 'within_limit';
};

const describeCriterion = (criterion) => {
    if (!criterion) return 'Sin criterio vigente: el resultado quedará pendiente de evaluación.';
    if (criterion.type === 'not_applicable') return `No aplica para este punto (${criterion.reference} · ${criterion.version}).`;

    const limit = {
        range: `${formatLimit(criterion.min)} a ${formatLimit(criterion.max)} ${criterion.unit}`,
        max: `≤ ${formatLimit(criterion.max)} ${criterion.unit}`,
        min: `≥ ${formatLimit(criterion.min)} ${criterion.unit}`,
    }[criterion.type];

    return `Criterio vigente: ${limit} (${criterion.reference} · ${criterion.version}, desde ${criterion.valid_from}).`;
};

const measurementForm = document.querySelector('[data-measurement-form]');

if (measurementForm instanceof HTMLFormElement) {
    const config = JSON.parse(measurementForm.dataset.config ?? '{}');
    const pointSelect = measurementForm.querySelector('[data-measurement-point]');
    const parameterSelect = measurementForm.querySelector('[data-measurement-parameter]');
    const unitSelect = measurementForm.querySelector('[data-measurement-unit]');
    const valueInput = measurementForm.querySelector('[data-measurement-value]');
    const hint = measurementForm.querySelector('[data-measurement-hint]');
    const unitWarning = measurementForm.querySelector('[data-measurement-unit-warning]');
    const preview = measurementForm.querySelector('[data-measurement-result]');

    const currentParameter = () => config.points?.[pointSelect.value]?.parameters?.[parameterSelect.value];

    const expectedUnit = () => {
        const parameter = currentParameter();
        return parameter?.criterion?.unit ?? parameter?.unit ?? null;
    };

    const updatePreview = () => {
        const parameter = currentParameter();
        const expected = expectedUnit();
        const mismatch = Boolean(expected) && unitSelect.value !== expected;

        unitWarning.hidden = !mismatch;
        if (mismatch) {
            unitWarning.textContent = `Unidad incompatible: el criterio usa ${expected} y elegiste ${unitSelect.value}. Se guardará sin clasificar hasta resolver la discrepancia.`;
        }

        const value = Number.parseFloat(valueInput.value);
        if (Number.isNaN(value)) {
            preview.hidden = true;
            return;
        }

        const state = mismatch ? 'pending' : classify(value, parameter?.criterion);
        preview.className = `env-callout${state === 'outside_limit' || mismatch ? ' warning' : ''}`;
        preview.textContent = `Vista previa del estado: ${config.states[state].label}.`;
        preview.hidden = false;
    };

    const updateParameter = () => {
        const parameter = currentParameter();
        if (parameter) unitSelect.value = parameter.criterion?.unit ?? parameter.unit;
        hint.textContent = describeCriterion(parameter?.criterion);
        updatePreview();
    };

    const updatePoint = () => {
        const parameters = config.points?.[pointSelect.value]?.parameters ?? {};
        parameterSelect.replaceChildren(...Object.entries(parameters).map(([key, parameter]) => new Option(parameter.label, key)));
        updateParameter();
    };

    pointSelect.addEventListener('change', updatePoint);
    parameterSelect.addEventListener('change', updateParameter);
    unitSelect.addEventListener('change', updatePreview);
    valueInput.addEventListener('input', updatePreview);

    updatePoint();
}

const matrix = document.querySelector('[data-matrix]');

if (matrix) {
    const filters = document.querySelectorAll('[data-matrix-filter]');
    const empty = document.querySelector('[data-matrix-empty]');

    const applyFilters = () => {
        const active = Object.fromEntries([...filters].map((filter) => [filter.dataset.matrixFilter, filter.value]));
        let visible = 0;

        matrix.querySelectorAll('tbody tr[data-state]').forEach((row) => {
            const matches = (!active.point || row.dataset.point === active.point)
                && (!active.state || row.dataset.state === active.state);
            row.hidden = !matches;
            if (matches) visible += 1;
        });

        if (empty) empty.hidden = visible > 0;
    };

    filters.forEach((filter) => filter.addEventListener('change', applyFilters));
}

if (document.querySelector('.env-flash[role="alert"], .env-flash[role="status"]')) {
    document.querySelector('.env-flash')?.scrollIntoView({ block: 'center' });
}
