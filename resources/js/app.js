import './bootstrap';
import './bootstrap';
import './dashboard';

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
