/**
 * In-page webcam capture for laptops and desktops, whose browsers ignore the
 * file input's `capture` attribute and open a file picker instead. Phones and
 * tablets keep using their native camera through the file input.
 *
 * The window offers Capture photo (a JPEG frame) and Record video
 * (MediaRecorder, WEBM or MP4 depending on the browser). Recording stops by
 * itself after MAX_RECORDING_SECONDS so the video stays under the 25 MB limit.
 *
 * Browsers only allow camera access on secure origins: HTTPS, or
 * http://localhost / http://127.0.0.1 during development.
 */

const MAX_RECORDING_SECONDS = 60;
const VIDEO_BITS_PER_SECOND = 2_500_000;
const RECORDING_TYPES = ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4'];

/** Whether "Take photo or video" should use the in-page webcam window. */
export function shouldUseWebcam() {
    const touchFirst = window.matchMedia?.('(pointer: coarse)').matches ?? false;
    return !touchFirst && window.isSecureContext && Boolean(navigator.mediaDevices?.getUserMedia);
}

/**
 * Open the webcam window and resolve with the captured photo or recorded video
 * as a File, or null if the volunteer cancels. Rejects when no camera is
 * available, access is denied, or the frame cannot be captured, so the caller
 * can fall back.
 */
export async function captureFromWebcam(modal) {
    const video = modal.querySelector('[data-camera-video]');
    const captureButton = modal.querySelector('[data-camera-capture]');
    const recordButton = modal.querySelector('[data-camera-record]');
    const cancelButton = modal.querySelector('[data-camera-cancel]');
    const recordingStatus = modal.querySelector('[data-camera-recording]');
    const stream = await openCamera();
    const recordingType = window.MediaRecorder ? RECORDING_TYPES.find((type) => MediaRecorder.isTypeSupported(type)) : null;

    video.srcObject = stream;
    recordButton.hidden = !recordingType;
    recordButton.textContent = 'Record video';
    recordingStatus.hidden = true;
    modal.hidden = false;
    document.body.classList.add('status-modal-open');
    captureButton.focus();

    return new Promise((resolve, reject) => {
        let recorder = null;
        let timer = null;

        const finish = (file, error = null) => {
            clearInterval(timer);
            if (recorder?.state === 'recording') {
                recorder.onstop = null;
                recorder.stop();
            }
            stream.getTracks().forEach((track) => track.stop());
            video.srcObject = null;
            modal.hidden = true;
            captureButton.disabled = false;
            document.body.classList.remove('status-modal-open');
            captureButton.removeEventListener('click', onCapture);
            recordButton.removeEventListener('click', onRecord);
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
            }
        };
        const onRecord = () => {
            if (recorder?.state === 'recording') {
                recorder.stop();
                return;
            }
            const chunks = [];
            recorder = new MediaRecorder(stream, { mimeType: recordingType, videoBitsPerSecond: VIDEO_BITS_PER_SECOND });
            recorder.ondataavailable = (event) => { if (event.data.size) chunks.push(event.data); };
            recorder.onstop = () => finish(chunksToFile(chunks, recordingType));
            recorder.start(1000);

            const startedAt = Date.now();
            const tick = () => {
                const seconds = Math.floor((Date.now() - startedAt) / 1000);
                recordingStatus.textContent = `● Recording ${formatTime(seconds)} / ${formatTime(MAX_RECORDING_SECONDS)}`;
                if (seconds >= MAX_RECORDING_SECONDS && recorder.state === 'recording') recorder.stop();
            };
            tick();
            timer = setInterval(tick, 500);
            recordingStatus.hidden = false;
            recordButton.textContent = 'Stop recording';
            captureButton.disabled = true;
        };
        const onCancel = () => finish(null);
        const onKeydown = (event) => {
            if (event.key === 'Escape') finish(null);
        };

        captureButton.addEventListener('click', onCapture);
        recordButton.addEventListener('click', onRecord);
        cancelButton.addEventListener('click', onCancel);
        document.addEventListener('keydown', onKeydown);
    });
}

/** Camera with microphone for video sound; camera only if the microphone is missing or blocked. */
async function openCamera() {
    const video = { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } };
    try {
        return await navigator.mediaDevices.getUserMedia({ video, audio: true });
    } catch (error) {
        return navigator.mediaDevices.getUserMedia({ video, audio: false });
    }
}

async function frameToFile(video) {
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
    if (!blob) throw new Error('The camera image could not be captured.');

    return new File([blob], `incident-photo-${timestamp()}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
}

function chunksToFile(chunks, recordingType) {
    const type = recordingType.split(';')[0];
    const extension = type === 'video/mp4' ? 'mp4' : 'webm';

    return new File(chunks, `incident-video-${timestamp()}.${extension}`, { type, lastModified: Date.now() });
}

function timestamp() {
    return new Date().toISOString().slice(0, 19).replace(/[T:]/g, '-');
}

function formatTime(seconds) {
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}
