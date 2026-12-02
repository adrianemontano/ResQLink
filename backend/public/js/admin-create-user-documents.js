(() => {
    const form = document.querySelector('[data-admin-user-create]');
    const documentSection = form?.querySelector('[data-volunteer-document-fields]');
    const documentGrid = form?.querySelector('[data-volunteer-document-grid]');
    const documentHint = form?.querySelector('[data-volunteer-documents-hint]');
    const documentDescription = form?.querySelector('[data-volunteer-documents-description]');
    const roleInput = form?.querySelector('#role_id-dropdown [data-dropdown-value]');
    if (!form || !documentSection || !documentGrid || !documentHint || !documentDescription || !roleInput) return;

    const volunteerRoleId = form.dataset.volunteerRoleId;
    const updateDocumentFields = () => {
        const isVolunteer = roleInput.value === volunteerRoleId;
        documentGrid.hidden = !isVolunteer;
        documentHint.hidden = isVolunteer;
        documentDescription.hidden = !isVolunteer;
        documentSection.querySelectorAll('input[type="file"]').forEach((input) => {
            input.disabled = !isVolunteer;
        });
    };

    roleInput.addEventListener('change', updateDocumentFields);
    updateDocumentFields();
})();
