/**
 * "Additional photos or videos" picker (views/volunteer/incidents/partials/media-field.blade.php).
 * Shows the chosen file names next to the styled "Choose files" button and lets
 * the user clear the selection. Code that clears the input itself (for example
 * a script that resets the form) should dispatch a
 * `change` event so the names are refreshed.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-media-picker]').forEach(initializeMediaPicker);
});

function initializeMediaPicker(picker) {
    const input = picker.querySelector('[data-media-input]');
    const names = picker.querySelector('[data-media-names]');
    const clear = picker.querySelector('[data-media-clear]');

    const render = () => {
        const files = [...(input.files || [])];
        names.textContent = files.length === 0
            ? 'No files chosen'
            : files.length === 1
                ? files[0].name
                : `${files.length} files: ${files.map((file) => file.name).join(', ')}`;
        names.title = files.length ? files.map((file) => file.name).join('\n') : '';
        names.classList.toggle('has-files', files.length > 0);
        clear.hidden = files.length === 0;
    };

    input.addEventListener('change', render);
    clear.addEventListener('click', () => {
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.focus();
    });
    render();
}
