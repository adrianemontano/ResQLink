let nextMemberFieldId = Date.now();

document.querySelectorAll('[data-team-member-form]').forEach(updateAddButton);

document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const addButton = target.closest('[data-add-team-member-field]');
    if (addButton) {
        const form = addButton.closest('[data-team-member-form]');
        const fields = form?.querySelector('[data-team-member-fields]');
        const template = fields?.querySelector('[data-team-member-row]');
        if (!form || !fields || !template) return;

        const row = template.cloneNode(true);
        const input = row.querySelector('input');
        const label = row.querySelector('label');
        if (!input || !label) return;

        input.id = `team-member-input-${nextMemberFieldId++}`;
        input.value = '';
        label.htmlFor = input.id;
        fields.append(row);
        input.focus();
        updateAddButton(form);
        return;
    }

    const removeButton = target.closest('[data-remove-team-member-field]');
    if (!removeButton) return;

    const form = removeButton.closest('[data-team-member-form]');
    const row = removeButton.closest('[data-team-member-row]');
    const fields = form?.querySelector('[data-team-member-fields]');
    if (!form || !row || !fields) return;

    const rows = fields.querySelectorAll('[data-team-member-row]');
    if (rows.length === 1) {
        row.querySelector('input').value = '';
    } else {
        row.remove();
    }

    updateAddButton(form);
});

function updateAddButton(form) {
    const addButton = form.querySelector('[data-add-team-member-field]');
    if (!addButton) return;

    const maxFields = Number(form.dataset.maxMemberFields);
    const fieldCount = form.querySelectorAll('[data-team-member-row]').length;
    addButton.disabled = fieldCount >= maxFields;
    addButton.setAttribute('aria-disabled', String(addButton.disabled));
}
