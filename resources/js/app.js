import './bootstrap';
import './environment';
import './survey-viewer';

const readingPanel = document.querySelector('[data-reading-estimates]');
if (readingPanel) {
    const estimates = JSON.parse(readingPanel.dataset.readingEstimates);
    const fields = readingPanel.querySelector('form').elements;
    const estimate = readingPanel.querySelector('[data-reading-estimate]');

    // Misma regla que el servidor: "4.866" son 4866, "4.866,5" son 4866.5 y "4885.5" son 4885.5.
    const parseReading = (input) => {
        let text = String(input).replace(/[\s ]/g, '');
        if (text.includes(',')) text = text.replace(/\./g, '').replace(',', '.');
        else if (/^\d{1,3}(\.\d{3})+$/.test(text)) text = text.replace(/\./g, '');
        return /^\d+(\.\d+)?$/.test(text) ? Number(text) : null;
    };

    const updateReadingEstimate = () => {
        const meter = estimates[fields.meter.value];
        if (!meter) {
            estimate.textContent = 'Selecciona un medidor para consultar la lectura anterior.';
            return;
        }
        fields.unit.value = meter.unit;
        const previous = meter.previous;
        const unit = meter.unit === 'm3' ? 'm³' : 'L';
        const detail = previous === null ? 'Sin lectura anterior.' : `Lectura anterior: ${previous} ${unit}.`;
        if (meter.type === 'cumulative' && (previous === null || fields.baseline.value)) {
            estimate.textContent = `${detail} La captura se registra como línea base.`;
            return;
        }
        if (fields.value.value === '') {
            estimate.textContent = detail;
            return;
        }
        const current = parseReading(fields.value.value);
        if (current === null) {
            estimate.textContent = `${detail} Escribe un número válido, por ejemplo 4.866 o 4.885,5.`;
            return;
        }
        const delta = current - (meter.type === 'cumulative' ? Number(previous) : 0);
        estimate.textContent = delta < 0
            ? `${detail} Revisa el valor o confirma reinicio o sustitución.`
            : `${detail} Consumo estimado: ${(delta / (meter.unit === 'L' ? 1000 : 1)).toLocaleString('es-MX', { maximumFractionDigits: 6 })} m³.`;
    };
    ['meter', 'value', 'baseline', 'unit'].forEach((field) => fields[field].addEventListener('input', updateReadingEstimate));
    updateReadingEstimate();
}

const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebar = document.querySelector('#primary-navigation');
const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
const mobileNavigation = window.matchMedia('(max-width: 760px)');
const notificationToggle = document.querySelector('[data-notification-toggle]');
const notificationPanel = document.querySelector('#notification-panel');
const notificationCount = document.querySelector('[data-notification-count]');
const contextNotice = document.querySelector('[data-context-notice]');
const demoAnnouncer = document.querySelector('[data-demo-announcer]');

function syncNavigation() {
    if (!sidebar || !sidebarToggle) return;
    const isMobile = mobileNavigation.matches;
    const isOpen = isMobile
        ? document.body.classList.contains('navigation-open')
        : !document.body.classList.contains('navigation-collapsed');
    sidebar.inert = isMobile && !isOpen;
    sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    sidebarToggle.setAttribute('aria-label', isMobile
        ? (isOpen ? 'Cerrar navegación' : 'Abrir navegación')
        : (isOpen ? 'Contraer navegación' : 'Expandir navegación'));
}

function closeMobileNavigation() {
    if (!document.body.classList.contains('navigation-open')) return;
    sidebarToggle?.focus();
    document.body.classList.remove('navigation-open');
    syncNavigation();
}

syncNavigation();
mobileNavigation.addEventListener('change', () => {
    document.body.classList.remove('navigation-open');
    syncNavigation();
});
sidebarBackdrop?.addEventListener('click', closeMobileNavigation);

sidebarToggle?.addEventListener('click', () => {
    if (mobileNavigation.matches) {
        if (document.body.classList.contains('navigation-open')) {
            closeMobileNavigation();
        } else {
            document.body.classList.add('navigation-open');
            syncNavigation();
            sidebar?.querySelector('[aria-current="page"], .nav-link')?.focus();
        }
        return;
    }

    document.body.classList.toggle('navigation-collapsed');
    syncNavigation();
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

    closeMobileNavigation();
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

        const label = selector.options[selector.selectedIndex].text;
        contextNotice.textContent = selector.id === 'installation-selector' && document.querySelector('[data-environment]')
            ? `Instalación seleccionada: ${label}.`
            : `${label} seleccionado. El cambio es solo visual; se muestran datos ficticios.`;
    });
});

document.querySelectorAll('[data-demo-action]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!demoAnnouncer || !(button instanceof HTMLButtonElement)) return;

        demoAnnouncer.textContent = button.dataset.demoAction ?? 'Acción de demostración completada.';
    });
});
