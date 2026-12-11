import { initSidebar } from './dashboard/sidebar.js';

document.addEventListener('DOMContentLoaded', function () {
    initSidebar();

    document.querySelectorAll('.tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tab-btn').forEach(function (b) {
                b.classList.remove('bg-surface', 'text-text-primary', 'shadow-xs');
                b.classList.add('text-text-secondary');
            });
            btn.classList.add('bg-surface', 'text-text-primary', 'shadow-xs');
            btn.classList.remove('text-text-secondary');
        });
    });
});
