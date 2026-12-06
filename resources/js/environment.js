const workspace = document.querySelector('[data-environment]');

if (workspace) initializeEnvironment(workspace);

async function initializeEnvironment(root) {
    const context = document.querySelector('#installation-selector');
    const results = root.querySelector('[data-environment-results]');
    const status = root.querySelector('[data-environment-status]');
    const filters = root.querySelector('[data-matrix-filters]');
    const matrixPoint = filters?.querySelector('[name="matrix_point"]');
    const matrixParameter = filters?.querySelector('[name="matrix_parameter"]');
    const matrixState = filters?.querySelector('[name="matrix_state"]');
    const forms = Array.from(root.querySelectorAll('[data-environment-form]'));
    let data;
    try {
        data = await request();
    } catch (error) {
        status.textContent = error.message;
        forms.forEach((form) => { form.querySelector('button').disabled = true; });
        return;
    }
    const { installations, units } = data;
    context.replaceChildren(new Option('Toda la empresa', 'company'),
        ...Object.entries(installations).map(([id, label]) => new Option(label, id)));
    const selectedInstallation = new URLSearchParams(window.location.search).get('installation');
    if (selectedInstallation && Object.hasOwn(installations, selectedInstallation)) context.value = selectedInstallation;

    async function request(operation, input) {
        const endpoint = root.dataset.endpoint;
        const response = await fetch(operation ? endpoint + '/' + operation : endpoint, {
            method: operation ? 'POST' : 'GET',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
            body: input,
        });
        if (response.ok) return response.json();

        const body = await response.json().catch(() => ({}));
        const validation = Object.values(body.errors ?? {}).flat()[0];
        const messages = {
            401: 'Inicia sesión para continuar.',
            403: 'Tu cuenta no tiene acceso a esta operación.',
            404: 'El registro solicitado no está disponible para tu instalación.',
            419: 'La sesión venció. Recarga la pantalla para continuar.',
        };
        throw new Error(validation ?? messages[response.status] ?? 'No se pudo completar la operación.');
    }

    function download(url, label) {
        if (!url) return null;
        const link = element('a', label, 'text-link');
        link.href = url;
        return link;
    }

    const pointFor = (id) => data.points.find((point) => point.id === id);
    const pointLabel = (point) => `${installations[point.installation]} · ${point.name}`;
    const visible = (point) => context.value === 'company' || point.installation === context.value;
    const byDate = (first, second) => first.date.localeCompare(second.date);
    const element = (tag, value, className) => {
        const node = document.createElement(tag);
        node.textContent = value;
        if (className) node.className = className;
        return node;
    };

    function table(title, headings, rows, emptyMessage = 'Sin registros para la instalación seleccionada.') {
        const panel = element('section', '', 'panel');
        panel.append(element('h2', title));
        if (!rows.length) {
            panel.append(element('p', emptyMessage));
            results.append(panel);
            return;
        }
        const scroll = element('div', '', 'environment-table-scroll');
        const grid = document.createElement('table');
        grid.setAttribute('aria-label', title);
        const header = grid.createTHead().insertRow();
        headings.forEach((heading) => {
            const cell = element('th', heading);
            cell.scope = 'col';
            header.append(cell);
        });
        const body = grid.createTBody();
        rows.forEach((values) => {
            const row = body.insertRow();
            values.forEach((value) => {
                const cell = row.insertCell();
                if (value instanceof HTMLElement) cell.append(value);
                else cell.textContent = value || '—';
            });
        });
        scroll.append(grid);
        panel.append(scroll);
        results.append(panel);
    }

    function render() {
        results.replaceChildren();
        const points = data.points.filter(visible);
        const measurements = data.measurements.filter(({ point }) => visible(pointFor(point))).sort((first, second) => byDate(second, first));
        const studies = data.studies.filter(({ point }) => visible(pointFor(point))).sort(byDate);
        const pointCell = (entry) => pointLabel(pointFor(entry.point));
        const evaluation = (entry) => entry.evaluation;
        const badge = ({ label, tone }) => element('span', label, `status-pill ${tone}`);
        const criterionText = (entry) => {
            if (!entry) return 'Sin criterio vigente';
            if (entry.exempt) return 'Determinación explícita de no aplicación';
            const limits = [entry.min !== '' && `≥ ${entry.min}`, entry.max !== '' && `≤ ${entry.max}`].filter(Boolean);
            return `${limits.join(' y ')} ${entry.unit} · Banda ${entry.band}`;
        };

        if (root.dataset.environment === 'aguas-residuales') {
            table('Puntos de descarga', ['Instalación y punto', 'Destino', 'Volumen', 'Parámetros', 'Última medición', 'Fuera del límite'], points.map((point) => {
                const history = measurements.filter((entry) => entry.point === point.id);
                return [pointLabel(point), point.destination, `${point.volume} m³`, point.parameters.join(', '), history[0]?.date,
                    String(history.filter((entry) => evaluation(entry).tone === 'outside').length)];
            }));
            const calendar = [
                ...data.sampling.filter(({ point }) => visible(pointFor(point))).map((entry) => ({ ...entry, detail: 'Muestreo programado' })),
                ...studies.filter(({ report }) => !report).map((entry) => ({ ...entry, detail: entry.analysis })),
            ].sort(byDate);
            table('Calendario de muestreos', ['Instalación y punto', 'Fecha', 'Actividad'], calendar.map((entry) => [pointCell(entry), entry.date, entry.detail]));
            table('Historial de mediciones', ['Instalación y punto', 'Fecha', 'Parámetro', 'Resultado', 'Método', 'Procedencia', 'Evidencia', 'Observaciones', 'Estado'],
                measurements.map((entry) => [pointCell(entry), entry.date, entry.parameter, `${entry.value} ${entry.unit}`, entry.method, entry.source, download(entry.evidence, 'Descargar evidencia'), entry.notes, badge(evaluation(entry))]));
        }
        if (root.dataset.environment === 'cumplimiento') {
            options(matrixPoint, points.map((point) => [point.id, pointLabel(point)]), 'Todos los puntos');
            options(matrixParameter, [...new Set(measurements.map(({ parameter }) => parameter))].sort().map((parameter) => [parameter, parameter]), 'Todos los parámetros');
            const states = new Map(measurements.map(({ evaluation: item }) => [item.code, item.label]));
            options(matrixState, [...states].sort((first, second) => first[1].localeCompare(second[1], 'es')), 'Todos los estados');
            const filtered = measurements.filter((entry) =>
                (!matrixPoint.value || entry.point === matrixPoint.value)
                && (!matrixParameter.value || entry.parameter === matrixParameter.value)
                && (!matrixState.value || entry.evaluation.code === matrixState.value));
            filters.hidden = false;
            filters.querySelector('[data-matrix-count]').textContent = `${filtered.length} de ${measurements.length} resultados`;
            table('Matriz de evaluación ambiental', ['Instalación y punto', 'Fecha', 'Parámetro', 'Resultado', 'Criterio ambiental', 'Referencia y versión', 'Evidencia', 'Estado'],
                filtered.map((entry) => {
                    const result = evaluation(entry);
                    return [pointCell(entry), entry.date, entry.parameter, `${entry.value} ${entry.unit}`, criterionText(result.criterion), result.criterion?.reference, download(entry.evidence, 'Descargar evidencia'), badge(result)];
                }), 'Sin resultados con los filtros seleccionados.');
            table('Criterios por punto y vigencia', ['Instalación y punto', 'Parámetro', 'Desde', 'Hasta', 'Criterio ambiental', 'Referencia y versión'],
                data.criteria.filter(({ point }) => visible(pointFor(point))).map((entry) => [pointCell(entry), entry.parameter, entry.from, entry.until || 'Abierta', criterionText(entry), entry.reference]));
        }
        if (root.dataset.environment === 'laboratorios') {
            const received = studies.filter(({ report }) => report).length;
            const summary = element('section', '', 'metric-grid');
            summary.setAttribute('aria-label', 'Resumen de laboratorios y estudios');
            for (const [label, total] of [
                ['Laboratorios de la organización', data.laboratories.length],
                ['Estudios pendientes de informe', studies.length - received],
                ['Informes recibidos', received],
            ]) {
                const card = element('article', '', 'metric-card');
                card.append(element('p', label), element('strong', String(total)));
                summary.append(card);
            }
            results.append(summary);
            table('Directorio de laboratorios', ['Laboratorio', 'Acreditación', 'Vigencia hasta', 'Alcance y análisis', 'Constancia'],
                data.laboratories.map((entry) => [entry.name, entry.accreditation, entry.until, entry.scope, download(entry.certificate, 'Descargar constancia')]));
            table('Solicitudes e informes', ['Instalación y punto', 'Laboratorio', 'Fecha', 'Análisis solicitado', 'Estado', 'Informe'],
                studies.map((entry) => [pointCell(entry), data.laboratories.find(({ id }) => id === entry.laboratory).name, entry.date,
                    entry.analysis, entry.report ? 'Informe recibido' : 'Programado', download(entry.report, 'Descargar informe')]));
        }
    }

    function options(select, entries, placeholder = 'Selecciona una opción') {
        if (!select) return;
        const previous = select.value;
        select.replaceChildren(new Option(placeholder, ''), ...entries.map(([id, label]) => new Option(label, id)));
        if (entries.some(([id]) => id === previous)) select.value = previous;
    }

    function refreshForms() {
        const points = data.points.filter(visible).map((point) => [point.id, pointLabel(point)]);
        forms.forEach(({ elements }) => {
            options(elements.point, points);
            options(elements.id, points);
            options(elements.installation, Object.entries(installations));
            options(elements.laboratory, data.laboratories.map(({ id, name }) => [id, name]));
            options(elements.study, data.studies.filter(({ point }) => visible(pointFor(point)))
                .map(({ id, point, date, analysis }) => [id, `${pointLabel(pointFor(point))} · ${date} · ${analysis}`]));
            updateParameters(elements);
        });
    }

    function updateParameters(elements) {
        if (elements.parameter) {
            const applicable = pointFor(elements.point.value)?.parameters ?? [];
            options(elements.parameter, applicable.filter((name) => Object.hasOwn(units, name)).map((name) => [name, name]));
            updateUnit(elements);
        }
    }

    function updateUnit(elements) {
        if (!elements.unit || !elements.parameter) return;
        const unit = units[elements.parameter.value];
        options(elements.unit, unit ? [[unit, unit]] : [], 'Selecciona el parámetro');
        elements.unit.value = unit ?? '';
    }

    const pointForm = root.querySelector('[data-environment-form="point"]');
    if (pointForm) {
        const fields = pointForm.elements;
        Object.keys(units).forEach((parameter) => {
            const label = document.createElement('label');
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'parameters';
            checkbox.value = parameter;
            label.append(checkbox, ` ${parameter}`);
            root.querySelector('[data-parameter-checks]').append(label);
        });
        fields.id.addEventListener('change', () => {
            const point = pointFor(fields.id.value);
            fields.installation.value = point?.installation ?? (context.value === 'company' ? '' : context.value);
            fields.installation.disabled = Boolean(point) || context.value !== 'company';
            fields.name.value = point?.name ?? '';
            fields.destination.value = point?.destination ?? '';
            fields.volume.value = point?.volume ?? '';
            Array.from(fields.parameters).forEach((checkbox) => {
                checkbox.checked = point?.parameters.includes(checkbox.value) ?? false;
            });
        });
    }

    function refresh() {
        refreshForms();
        pointForm?.elements.id.dispatchEvent(new Event('change'));
        render();
    }

    forms.forEach((form) => {
        const fields = form.elements;
        fields.point?.addEventListener('change', () => updateParameters(fields));
        fields.parameter?.addEventListener('change', () => updateUnit(fields));
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const input = new FormData(form);
            input.getAll('parameters').forEach((parameter) => input.append('parameters[]', parameter));
            input.delete('parameters');
            if (fields.installation?.disabled) input.set('installation', fields.installation.value);

            const button = form.querySelector('button');
            button.disabled = true;
            try {
                data = await request(form.dataset.environmentForm, input);
                status.textContent = 'Cambios guardados.';
                form.reset();
                refresh();
            } catch (error) {
                status.textContent = error.message;
            } finally {
                button.disabled = false;
                status.scrollIntoView({ block: 'nearest' });
            }
        });
    });

    context.addEventListener('change', refresh);
    filters?.addEventListener('change', render);
    refresh();
}
