document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.querySelector('#add-team-modal');
    const openButton = document.querySelector('[data-team-modal-open]');

    if (!(dialog instanceof HTMLDialogElement) || !openButton) return;

    document.querySelectorAll('[data-team-modal-close]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });

    openButton.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => openButton.focus());

    if (dialog.dataset.openOnLoad === 'true') dialog.showModal();
});
