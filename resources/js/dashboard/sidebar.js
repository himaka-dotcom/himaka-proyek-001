export const SIDEBAR_MIN = 240;
export const SIDEBAR_MAX = 420;
export const SIDEBAR_DEFAULT = 288;

const WIDTH_KEY = 'himaka:sidebar-width';
const CLOSED_KEY = 'himaka:sidebar-closed';

export function clampSidebarWidth(value) {
    const width = Number.parseInt(value, 10);
    if (Number.isNaN(width)) return SIDEBAR_DEFAULT;
    return Math.min(SIDEBAR_MAX, Math.max(SIDEBAR_MIN, width));
}

export function initSidebar() {
    const sidebar = document.getElementById('admin-sidebar');
    if (!sidebar) return;

    const root = document.documentElement;
    const toggles = document.querySelectorAll('[data-sidebar-toggle]');
    const resizer = document.getElementById('sidebar-resizer');
    const savedWidth = localStorage.getItem(WIDTH_KEY);

    const syncToggle = () => {
        toggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', String(!root.classList.contains('sidebar-closed')));
        });
    };

    if (savedWidth !== null) {
        root.style.setProperty('--sidebar-w', clampSidebarWidth(savedWidth) + 'px');
    }
    if (localStorage.getItem(CLOSED_KEY) === '1') {
        root.classList.add('sidebar-closed');
    }
    syncToggle();

    toggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const closed = root.classList.toggle('sidebar-closed');
            localStorage.setItem(CLOSED_KEY, closed ? '1' : '0');
            syncToggle();
        });
    });

    if (!resizer) return;

    const applyWidth = (value) => {
        const width = clampSidebarWidth(value);
        root.style.setProperty('--sidebar-w', width + 'px');
        resizer.setAttribute('aria-valuenow', String(width));
        return width;
    };

    let currentWidth = applyWidth(savedWidth ?? SIDEBAR_DEFAULT);
    let dragging = false;

    resizer.addEventListener('pointerdown', (event) => {
        dragging = true;
        currentWidth = Math.round(sidebar.getBoundingClientRect().width);
        resizer.setPointerCapture(event.pointerId);
        document.body.style.userSelect = 'none';
    });

    resizer.addEventListener('pointermove', (event) => {
        if (dragging) currentWidth = applyWidth(event.clientX);
    });

    const stopDrag = () => {
        if (!dragging) return;
        dragging = false;
        document.body.style.userSelect = '';
        localStorage.setItem(WIDTH_KEY, String(currentWidth));
    };

    resizer.addEventListener('pointerup', stopDrag);
    resizer.addEventListener('pointercancel', stopDrag);

    resizer.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        const step = event.key === 'ArrowRight' ? 16 : -16;
        currentWidth = applyWidth(Math.round(sidebar.getBoundingClientRect().width) + step);
        localStorage.setItem(WIDTH_KEY, String(currentWidth));
    });
}
