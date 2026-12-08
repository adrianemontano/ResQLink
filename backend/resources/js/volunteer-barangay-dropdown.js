/**
 * Barangay field on the volunteer incident forms, rendered with the shared
 * searchable <x-dropdown> component (#barangay-dropdown). Options come from the
 * local barangay GeoJSON; the map and pin set the value through here.
 */

const DROPDOWN_SELECTOR = '#barangay-dropdown';

/** The hidden input that holds the submitted barangay value, if the form has one. */
export function barangayValueField() {
    return document.querySelector(`${DROPDOWN_SELECTOR} [data-dropdown-value]`);
}

/** Fill the dropdown with the given barangay names, replacing earlier options. */
export function populateBarangayDropdown(names) {
    const dropdown = document.querySelector(DROPDOWN_SELECTOR);
    const menu = dropdown?.querySelector('.dispatcher-dropdown-menu');
    const emptyState = dropdown?.querySelector('[data-dropdown-empty]');
    if (!menu || !emptyState) return;

    const selectedValue = barangayValueField()?.value || '';
    menu.querySelectorAll('[data-dropdown-option]').forEach((option) => option.remove());
    [...new Set(names.filter(Boolean))]
        .sort((first, second) => first.localeCompare(second))
        .forEach((name) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'dispatcher-dropdown-option';
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', String(name === selectedValue));
            option.setAttribute('data-dropdown-option', '');
            option.dataset.value = name;
            option.dataset.label = name;
            option.tabIndex = -1;
            option.textContent = name;
            menu.insertBefore(option, emptyState);
        });
}

/** Set the barangay value and visible label, firing input/change only when it changed. */
export function setBarangayDropdownValue(field, value) {
    const dropdown = field.closest('[data-dispatcher-dropdown]');
    const trigger = dropdown?.querySelector('[data-dropdown-trigger]');
    if (!trigger) return;

    const changed = field.value !== value || trigger.value !== value;
    field.value = value;
    trigger.value = value;
    dropdown.querySelectorAll('[data-dropdown-option]').forEach((option) => {
        option.setAttribute('aria-selected', String(option.dataset.value === value));
    });

    if (changed) {
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    }
}
