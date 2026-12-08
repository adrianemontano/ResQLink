(function () {
    'use strict';

    var allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    var allowedMimeTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

    function initializePictureField(field) {
        var input = field.querySelector('[data-profile-picture-input]');
        var image = field.querySelector('[data-profile-picture-image]');
        var fallback = field.querySelector('[data-profile-picture-fallback]');
        var removeValue = field.querySelector('[data-remove-profile-picture]');
        var chooseButtons = field.querySelectorAll('[data-choose-profile-picture]');
        var chooseLabel = field.querySelector('[data-choose-profile-picture-label]');
        var removeButton = field.querySelector('[data-remove-profile-picture-button]');
        var status = field.querySelector('[data-profile-picture-status]');
        var error = field.querySelector('[data-profile-picture-error]');
        var dropzone = field.querySelector('[data-profile-picture-dropzone]') || field;
        var hasPicture = field.dataset.hasPicture === 'true';
        var originalSource = image.getAttribute('src') || '';
        var previewUrl = null;
        var maxSize = Number(input.dataset.maxSize);

        function showError(message) {
            error.textContent = message;
            error.hidden = !message;
            input.setAttribute('aria-invalid', message ? 'true' : 'false');
        }

        function showFallback() {
            image.hidden = true;
            fallback.hidden = false;
            image.removeAttribute('src');
        }

        function showOriginalPicture() {
            if (!originalSource) {
                showFallback();
                return;
            }

            image.src = originalSource;
            image.hidden = false;
            fallback.hidden = true;
        }

        function updateRemoveButton() {
            var hasSelection = input.files && input.files.length > 0;
            var markedForRemoval = removeValue.value === '1';
            removeButton.disabled = !hasSelection && !hasPicture && error.hidden;
            removeButton.textContent = markedForRemoval ? 'Keep current picture' : 'Remove';
            if (chooseLabel) {
                chooseLabel.textContent = hasPicture && !markedForRemoval ? 'Change Image' : 'Choose Image';
            }
        }

        function handleFile(file) {
            if (!file) return false;

            var extension = file.name.split('.').pop().toLowerCase();
            if (allowedExtensions.indexOf(extension) === -1 ||
                (file.type && allowedMimeTypes.indexOf(file.type.toLowerCase()) === -1)) {
                showError('Choose a JPG, JPEG, PNG, or WebP image.');
                input.value = '';
                updateRemoveButton();
                return false;
            }
            if (file.size > maxSize) {
                showError('The profile picture must not exceed 20 MB.');
                input.value = '';
                updateRemoveButton();
                return false;
            }

            showError('');
            removeValue.value = '0';
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            image.src = previewUrl;
            image.hidden = false;
            fallback.hidden = true;
            status.textContent = file.name;
            updateRemoveButton();
            return true;
        }

        chooseButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                input.click();
            });
        });

        input.addEventListener('change', function () {
            handleFile(input.files && input.files[0]);
        });

        dropzone.addEventListener('dragenter', function (event) {
            event.preventDefault();
            dropzone.classList.add('is-dragover');
        });

        dropzone.addEventListener('dragover', function (event) {
            event.preventDefault();
            dropzone.classList.add('is-dragover');
        });

        dropzone.addEventListener('dragleave', function (event) {
            if (!dropzone.contains(event.relatedTarget)) {
                dropzone.classList.remove('is-dragover');
            }
        });

        dropzone.addEventListener('drop', function (event) {
            event.preventDefault();
            dropzone.classList.remove('is-dragover');
            var files = event.dataTransfer && event.dataTransfer.files;
            if (!files || files.length === 0) return;

            var file = files[0];
            if (typeof DataTransfer !== 'undefined') {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            }
            handleFile(file);
        });

        removeButton.addEventListener('click', function () {
            showError('');

            if (input.files && input.files.length > 0) {
                input.value = '';
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = null;
                if (hasPicture && removeValue.value !== '1') {
                    showOriginalPicture();
                    status.textContent = 'Current picture';
                } else {
                    showFallback();
                    status.textContent = 'No picture selected.';
                }
            } else if (hasPicture && removeValue.value === '1') {
                removeValue.value = '0';
                showOriginalPicture();
                status.textContent = 'Current picture';
            } else if (hasPicture) {
                removeValue.value = '1';
                showFallback();
                status.textContent = 'Picture will be removed when saved.';
            } else {
                showFallback();
                status.textContent = 'No picture selected.';
            }

            updateRemoveButton();
        });

        field.closest('form').addEventListener('submit', function (event) {
            if (!error.hidden) {
                event.preventDefault();
                event.stopImmediatePropagation();
                if (chooseButtons[0]) chooseButtons[0].focus();
            }
        });

        if (removeValue.value === '1') {
            showFallback();
            status.textContent = 'Picture will be removed when saved.';
        }
        updateRemoveButton();
    }

    document.querySelectorAll('[data-profile-picture]').forEach(initializePictureField);
})();

