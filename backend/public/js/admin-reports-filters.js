(() => {
    const form = document.querySelector('[data-report-configuration]');
    const filters = document.querySelectorAll('[data-report-multi-filter]');
    const clearButton = form?.querySelector('[data-clear-report-filters]');

    filters.forEach((filter) => {
        const summary = filter.querySelector('[data-report-filter-summary]');
        const options = [...filter.querySelectorAll('[data-report-filter-option]')];
        if (!summary || options.length === 0) return;

        const updateSummary = () => {
            const selected = options.filter((option) => option.checked);
            if (selected.length === 0) {
                summary.textContent = filter.dataset.placeholder;
            } else if (selected.length === 1) {
                summary.textContent = selected[0].dataset.label;
            } else {
                summary.textContent = `${selected.length} selected`;
            }
            summary.setAttribute('aria-label', `${filter.dataset.label}: ${summary.textContent}`);
        };

        options.forEach((option) => option.addEventListener('change', updateSummary));
        updateSummary();
    });

    clearButton?.addEventListener('click', () => {
        form.querySelectorAll('[data-report-filter-option]').forEach((option) => {
            option.checked = false;
            option.dispatchEvent(new Event('change', { bubbles: true }));
        });
        const search = form.querySelector('[name="search"]');
        if (search) search.value = '';
        form.requestSubmit();
    });
})();
