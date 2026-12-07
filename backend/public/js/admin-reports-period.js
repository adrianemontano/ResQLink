(() => {
    const form = document.querySelector('[data-report-configuration]');
    const period = form?.querySelector('[name="period"]');
    const startDate = form?.querySelector('[name="start_date"]');
    const endDate = form?.querySelector('[name="end_date"]');
    const periodDescription = form?.querySelector('[data-report-period-description]');

    if (!period || !startDate || !endDate) return;

    const periodDescriptions = {
        daily: 'Daily reports show totals for one calendar day.',
        weekly: 'Weekly reports show daily totals from Monday through Sunday.',
        monthly: 'Monthly reports show daily totals for the selected month.',
        quarterly: 'Quarterly reports show monthly totals for the selected quarter.',
        yearly: 'Yearly reports show monthly totals for the selected year.',
        custom: 'Custom reports show daily totals across the selected date range.',
    };

    const updatePeriodDescription = () => {
        if (!periodDescription) return;
        periodDescription.textContent = [
            'Choose a report type and date range.',
            periodDescriptions[period.value] || periodDescriptions.custom,
            'Dates use Asia/Manila.',
        ].join(' ');
    };

    const updateDateDisplays = () => {
        form.querySelectorAll('[data-report-date-input]').forEach((input) => {
            const display = input.closest('.report-date-control')?.querySelector('[data-report-date-display]');
            if (display) display.textContent = input.value;
        });
    };

    const parseDate = (value) => {
        const [year, month, day] = value.split('-').map(Number);
        return new Date(Date.UTC(year, month - 1, day));
    };

    const formatDate = (date) => [
        date.getUTCFullYear(),
        String(date.getUTCMonth() + 1).padStart(2, '0'),
        String(date.getUTCDate()).padStart(2, '0'),
    ].join('-');

    const updateDateLimits = () => {
        startDate.max = endDate.value;
        endDate.min = startDate.value;
        if (startDate.value <= endDate.value) endDate.setCustomValidity('');
    };

    const applyPeriodRange = () => {
        if (period.value === 'custom') return updateDateLimits();

        const anchorValue = startDate.value || endDate.value;
        if (!anchorValue) return;

        const anchor = parseDate(anchorValue);
        const year = anchor.getUTCFullYear();
        const month = anchor.getUTCMonth();
        const day = anchor.getUTCDate();
        let start = anchor;
        let end = anchor;

        if (period.value === 'weekly') {
            start = new Date(Date.UTC(year, month, day - ((anchor.getUTCDay() + 6) % 7)));
            end = new Date(Date.UTC(start.getUTCFullYear(), start.getUTCMonth(), start.getUTCDate() + 6));
        } else if (period.value === 'monthly') {
            start = new Date(Date.UTC(year, month, 1));
            end = new Date(Date.UTC(year, month + 1, 0));
        } else if (period.value === 'quarterly') {
            const firstQuarterMonth = Math.floor(month / 3) * 3;
            start = new Date(Date.UTC(year, firstQuarterMonth, 1));
            end = new Date(Date.UTC(year, firstQuarterMonth + 3, 0));
        } else if (period.value === 'yearly') {
            start = new Date(Date.UTC(year, 0, 1));
            end = new Date(Date.UTC(year, 11, 31));
        }

        startDate.value = formatDate(start);
        endDate.value = formatDate(end);
        updateDateLimits();
        updateDateDisplays();
    };

    form.addEventListener('submit', (event) => {
        const validRange = startDate.value && endDate.value && startDate.value <= endDate.value;
        endDate.setCustomValidity(validRange ? '' : 'End Date must be on or after Start Date.');

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });

    period.addEventListener('change', applyPeriodRange);
    period.addEventListener('change', updatePeriodDescription);
    startDate.addEventListener('change', updateDateLimits);
    endDate.addEventListener('change', updateDateLimits);
    startDate.addEventListener('input', updateDateDisplays);
    startDate.addEventListener('change', updateDateDisplays);
    endDate.addEventListener('input', updateDateDisplays);
    endDate.addEventListener('change', updateDateDisplays);
    updateDateLimits();
    updateDateDisplays();
    updatePeriodDescription();
})();
