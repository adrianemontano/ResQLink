/**
 * Confirmation modals for the incident report forms (volunteer Submit and Edit
 * Incident, and the Admin form that shares the Submit form):
 * - before submitting or updating a report, with a short summary;
 * - before leaving the page with unsaved changes;
 * - before removing a selected photo (used by volunteer-incident-photo.js).
 *
 * The shared resqlink-forms.js validation runs first and stops the submit when
 * required fields are missing, so the confirmation only appears for a form that
 * passes those checks.
 */

let dialog;

/** Show a confirmation modal; resolves true when the user confirms. */
export function confirmAction({ title, message, details = [], confirmLabel = 'Yes, continue', cancelLabel = 'Cancel' }) {
    dialog ??= createDialog();
    dialog.querySelector('[data-confirm-title]').textContent = title;
    dialog.querySelector('[data-confirm-message]').textContent = message;
    dialog.querySelector('[data-confirm-yes]').textContent = confirmLabel;
    dialog.querySelector('[data-confirm-no]').textContent = cancelLabel;
    const list = dialog.querySelector('[data-confirm-details]');
    list.replaceChildren(...details.flatMap(([label, value]) => {
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value;
        return [term, description];
    }));
    list.hidden = details.length === 0;

    return new Promise((resolve) => {
        dialog.returnValue = '';
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
        dialog.showModal();
        dialog.querySelector('[data-confirm-yes]').focus();
    });
}

function createDialog() {
    const element = document.createElement('dialog');
    element.className = 'volunteer-confirm';
    element.setAttribute('aria-labelledby', 'volunteer-confirm-title');
    element.setAttribute('aria-describedby', 'volunteer-confirm-message');
    element.innerHTML = `
        <form method="dialog">
            <h2 id="volunteer-confirm-title" data-confirm-title></h2>
            <p id="volunteer-confirm-message" data-confirm-message></p>
            <dl class="volunteer-confirm-details" data-confirm-details></dl>
            <div class="volunteer-confirm-actions">
                <button type="submit" class="button secondary" value="cancel" data-confirm-no></button>
                <button type="submit" class="button" value="confirm" data-confirm-yes></button>
            </div>
        </form>`;
    // Clicking the dimmed backdrop cancels.
    element.addEventListener('click', (event) => {
        if (event.target === element) element.close('cancel');
    });
    document.body.append(element);
    return element;
}

/** Wire the submit and unsaved-changes confirmations for every incident report form. */
export function bindIncidentFormConfirmations() {
    document.querySelectorAll('form:has([data-submit-incident])').forEach((form) => {
        const isUpdate = form.querySelector('input[name="_method"]')?.value?.toUpperCase() === 'PATCH';
        let dirty = false;
        let submitting = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('change', () => { dirty = true; });

        form.addEventListener('submit', async (event) => {
            if (submitting) return;
            event.preventDefault();
            const confirmed = await confirmAction(isUpdate ? {
                title: 'Update this report?',
                message: 'Your changes will be saved and dispatchers will see the updated details. Photos or videos you add cannot be removed later.',
                details: reportSummary(form),
                confirmLabel: 'Yes, update',
            } : {
                title: 'Submit this report?',
                message: 'Please check the details below. Dispatchers will be notified as soon as you submit.',
                details: reportSummary(form),
                confirmLabel: 'Yes, submit',
            });
            if (!confirmed) return;
            submitting = true;
            form.querySelector('[data-submit-incident]')?.setAttribute('disabled', '');
            form.submit();
        });

        // Links that leave the page (Back, sidebar, header) ask first when there are unsaved changes.
        document.addEventListener('click', async (event) => {
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || !dirty || submitting || !leavesPage(link, event)) return;
            event.preventDefault();
            const leave = await confirmAction({
                title: 'Leave without saving?',
                message: isUpdate
                    ? 'Your changes to this report have not been saved.'
                    : 'This report has not been submitted. What you entered will be lost.',
                confirmLabel: 'Leave page',
                cancelLabel: 'Stay',
            });
            if (leave) {
                submitting = true;
                window.location.assign(link.href);
            }
        });
        // Reloading or closing the tab uses the browser's own prompt.
        window.addEventListener('beforeunload', (event) => {
            if (dirty && !submitting) event.preventDefault();
        });
    });
}

function leavesPage(link, event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey) return false;
    if (link.target === '_blank' || link.hasAttribute('download')) return false;
    const url = new URL(link.href, window.location.href);
    return url.protocol.startsWith('http') && !(url.pathname === window.location.pathname && url.hash);
}

function reportSummary(form) {
    const value = (selector) => form.querySelector(selector)?.value?.trim() || '';
    const files = [...form.querySelectorAll('input[type="file"][name]')]
        .reduce((total, input) => total + (input.files?.length || 0), 0);
    return [
        ['Category', value('[name="category"]') || 'Not selected'],
        ['Barangay', value('#barangay-dropdown [data-dropdown-value]') || 'Not selected'],
        ['Nearest landmark', value('[name="nearest_landmark"]') || 'Not provided'],
        ['Affected persons', value('[name="affected_population"]') || 'Not provided'],
        ['Impact radius', value('[name="impact_radius"]') ? `${value('[name="impact_radius"]')} m` : 'Not provided'],
        ['New photos or videos', files ? String(files) : 'None'],
    ];
}
