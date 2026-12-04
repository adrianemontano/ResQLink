const MAX_FILE_COUNT = 5;
const MAX_FILE_SIZE_BYTES = 25 * 1024 * 1024;

export function bindIncidentAttachmentValidation() {
    document.querySelectorAll('[data-incident-media]').forEach(bindAttachmentField);
}

function bindAttachmentField(input) {
    const form = input.form;
    const submitButton = form?.querySelector('[data-submit-incident]');
    const message = form?.querySelector('[data-media-validation]');
    const clearButton = form?.querySelector('[data-clear-media]');
    if (!form || !submitButton || !message) return;

    const updateValidation = () => {
        const files = [...input.files];
        const oversizedFiles = files.filter((file) => file.size > MAX_FILE_SIZE_BYTES);
        const errors = [];

        if (files.length > MAX_FILE_COUNT) {
            errors.push(`Choose no more than ${MAX_FILE_COUNT} additional files.`);
        }
        if (oversizedFiles.length > 0) {
            const names = oversizedFiles
                .slice(0, 3)
                .map((file) => file.name)
                .join(', ');
            const remaining = oversizedFiles.length - 3;
            const more = remaining > 0 ? ` and ${remaining} more` : '';
            errors.push(`Files over 25 MB: ${names}${more}. Choose smaller replacement files or clear the selection.`);
        }

        message.textContent = errors.join(' ');
        message.hidden = errors.length === 0;
        input.setAttribute('aria-invalid', String(errors.length > 0));
        submitButton.disabled = errors.length > 0;
        if (clearButton) clearButton.hidden = files.length === 0;

        return errors.length === 0;
    };

    input.addEventListener('change', updateValidation);
    clearButton?.addEventListener('click', () => {
        input.value = '';
        updateValidation();
        input.focus();
    });
    form.addEventListener('submit', (event) => {
        if (updateValidation()) return;
        event.preventDefault();
        input.focus();
    });

    updateValidation();
}
