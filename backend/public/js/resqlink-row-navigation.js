document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const row = target.closest('[data-row-navigation]');
    if (!row || target.closest('a, button, form, input, select, textarea, [role="button"]')) return;

    if (row.dataset.rowUrl) window.location.assign(row.dataset.rowUrl);
});

document.addEventListener('keydown', (event) => {
    const row = event.target;
    if (event.key !== 'Enter' || !(row instanceof HTMLTableRowElement)) return;
    if (!row.matches('[data-row-navigation]') || !row.dataset.rowUrl) return;

    event.preventDefault();
    window.location.assign(row.dataset.rowUrl);
});
