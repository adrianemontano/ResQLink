(() => {
    document.querySelectorAll('[data-document-dropzone]').forEach((dropzone) => {
        const fileInput = dropzone.querySelector('[data-document-file]');
        const fileName = dropzone.querySelector('[data-document-file-name]');
        if (!fileInput || !fileName) return;

        const updateFileName = () => {
            fileName.textContent = fileInput.files?.[0]?.name || 'No file selected';
        };

        fileInput.addEventListener('change', updateFileName);

        dropzone.addEventListener('dragover', (event) => {
            event.preventDefault();
            dropzone.classList.add('is-dragging');
        });

        dropzone.addEventListener('dragleave', (event) => {
            if (!(event.relatedTarget instanceof Node) || !dropzone.contains(event.relatedTarget)) {
                dropzone.classList.remove('is-dragging');
            }
        });

        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            dropzone.classList.remove('is-dragging');
            const files = event.dataTransfer?.files;
            if (!files?.length) return;
            if (files.length > 1) {
                fileInput.value = '';
                fileName.textContent = 'Drop one file at a time.';
                return;
            }

            fileInput.files = files;
            updateFileName();
        });
    });
})();
