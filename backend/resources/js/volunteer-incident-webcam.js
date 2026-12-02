export function shouldUseWebcam() {
    const touchFirst = window.matchMedia?.('(pointer: coarse)').matches ?? false;
    return !touchFirst && window.isSecureContext && Boolean(navigator.mediaDevices?.getUserMedia);
}

export async function captureFromWebcam(modal) {
    const video = modal.querySelector('[data-camera-video]');
    const captureButton = modal.querySelector('[data-camera-capture]');
    const cancelButton = modal.querySelector('[data-camera-cancel]');
    const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } },
        audio: false,
    });

    video.srcObject = stream;
    modal.hidden = false;
    document.body.classList.add('status-modal-open');
    captureButton.focus();

    return new Promise((resolve, reject) => {
        const finish = (file, error = null) => {
            stream.getTracks().forEach((track) => track.stop());
            video.srcObject = null;
            modal.hidden = true;
            document.body.classList.remove('status-modal-open');
            captureButton.removeEventListener('click', onCapture);
            cancelButton.removeEventListener('click', onCancel);
            document.removeEventListener('keydown', onKeydown);
            if (error) reject(error);
            else resolve(file);
        };
        const onCapture = async () => {
            captureButton.disabled = true;
            try {
                finish(await frameToFile(video));
            } catch (error) {
                finish(null, error);
            } finally {
                captureButton.disabled = false;
            }
        };
        const onCancel = () => finish(null);
        const onKeydown = (event) => {
            if (event.key === 'Escape') finish(null);
        };

        captureButton.addEventListener('click', onCapture);
        cancelButton.addEventListener('click', onCancel);
        document.addEventListener('keydown', onKeydown);
    });
}

async function frameToFile(video) {
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
    if (!blob) throw new Error('The camera image could not be captured.');
    const timestamp = new Date().toISOString().slice(0, 19).replace(/[T:]/g, '-');

    return new File([blob], `incident-photo-${timestamp}.jpg`, {
        type: 'image/jpeg',
        lastModified: Date.now(),
    });
}
