document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[data-report-print]')?.addEventListener('click', () => window.print());
});
