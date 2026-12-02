document.addEventListener('change', (event) => {
    const control = event.target;
    if (!(control instanceof HTMLElement)) return;

    const form = control.closest('form[data-auto-submit-filters]');
    if (form && control.matches('[data-dropdown-value], select')) {
        submitFilters(form);
    }
});

document.addEventListener('search', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) return;
    if (!input.matches('[data-filter-search][data-reset-filters-on-clear]') || input.value !== '') return;

    const form = input.closest('form[data-auto-submit-filters]');
    if (form) window.location.assign(form.action);
});

function submitFilters(form) {
    form.requestSubmit();
}

document.addEventListener('keydown', (event) => {
    const input = event.target;
    if (event.key !== 'Enter' || !(input instanceof HTMLInputElement)) return;
    if (!input.matches('[data-filter-search]')) return;

    const form = input.closest('form[data-auto-submit-filters]');
    if (!form) return;

    event.preventDefault();
    if (input.matches('[data-reset-filters-on-clear]') && input.value.trim() === '') {
        window.location.assign(form.action);
        return;
    }

    submitFilters(form);
});
