(() => {
    const page = document.querySelector('[data-admin-user-page]');
    if (!page) return;

    const toggleButton = page.querySelector('[data-user-edit-toggle]');
    const editActions = page.querySelector('[data-user-edit-actions]');
    const roleDropdown = page.querySelector('#role_id-dropdown');

    const setEditing = (enabled) => {
        page.dataset.editing = enabled ? 'true' : 'false';
        page.querySelectorAll('[data-user-editable]').forEach((field) => {
            field.disabled = !enabled;
        });

        roleDropdown?.querySelectorAll('[data-dropdown-value], [data-dropdown-trigger]')
            .forEach((field) => {
                field.disabled = !enabled;
            });

        if (toggleButton) {
            toggleButton.hidden = enabled;
        }
        if (editActions) {
            editActions.hidden = !enabled;
        }
    };

    toggleButton?.addEventListener('click', () => setEditing(true));
    page.querySelector('[data-user-edit-cancel]')?.addEventListener('click', () => {
        window.location.reload();
    });

    setEditing(page.dataset.editing === 'true');
})();
