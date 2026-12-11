/**
 * In-page webcam capture for laptops and desktops, whose browsers ignore the
 * file input's `capture` attribute and open a file picker instead. Phones and
 * tablets keep using their native camera through the file input.
 *
 * The window offers Capture photo (a JPEG frame) and Record video
 * (MediaRecorder, WEBM or MP4 depending on the browser) at 720p. Recording
 * stops by itself at RECORDING_MAX_SECONDS or RECORDING_MAX_BYTES, whichever
 * comes first, so a clip stays light (about 9 MB for 30 s at 2.5 Mbps). The
 * size limit also covers browsers that ignore the bitrate hint (Safari records
 * at about 10 Mbps). Stop is refused until MIN_VIDEO_SECONDS so accidental
 * half-second clips are not recorded. The returned File has `durationSeconds`
 * and `limitReached` = 'time' | 'size' when a limit stopped the recording.
 *
 * Browsers only allow camera access on secure origins: HTTPS, or
 * http://localhost / http://127.0.0.1 during development.
 */

import {
    formatSize,
    RECORDING_BITS_PER_SECOND,
    RECORDING_HEIGHT,
    RECORDING_MAX_BYTES,
    RECORDING_MAX_SECONDS,
    RECORDING_WIDTH,
    MIN_VIDEO_SECONDS,
} from './incident-media-limits';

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
    recordButton.classList.add('secondary');
    captureButton.hidden = false;
    recordingStatus.hidden = true;
    modal.hidden = false;
    document.body.classList.add('status-modal-open');
    captureButton.focus();

    return new Promise((resolve, reject) => {
        let recorder = null;
        let timer = null;
        let startedAt = 0;
        let minLengthWarning = false;
        const elapsedSeconds = () => (Date.now() - startedAt) / 1000;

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
                // No half-second clips: keep recording until the minimum length.
                if (elapsedSeconds() < MIN_VIDEO_SECONDS) {
                    minLengthWarning = true;
                    return;
                }
                recorder.stop();
                return;
            }
            const chunks = [];
            let recordedBytes = 0;
            let limitReached = null;
            const stopAt = (reason) => {
                if (recorder.state !== 'recording') return;
                limitReached = reason;
                recorder.stop();
            };
            recorder = new MediaRecorder(stream, { mimeType: recordingType, videoBitsPerSecond: RECORDING_BITS_PER_SECOND });
            // Data arrives every second, so the size check overshoots by at most one second of video.
            recorder.ondataavailable = (event) => {
                if (!event.data.size) return;
                chunks.push(event.data);
                recordedBytes += event.data.size;
                if (recordedBytes >= RECORDING_MAX_BYTES) stopAt('size');
            };
            recorder.onstop = () => {
                const file = chunksToFile(chunks, recordingType);
                file.limitReached = limitReached;
                file.durationSeconds = elapsedSeconds();
                finish(file);
            };
            recorder.start(1000);

            startedAt = Date.now();
            const tick = () => {
                const seconds = Math.floor((Date.now() - startedAt) / 1000);
                recordingStatus.textContent = minLengthWarning && seconds < MIN_VIDEO_SECONDS
                    ? `Keep recording: videos must be at least ${MIN_VIDEO_SECONDS} seconds (${formatTime(seconds)} / ${formatTime(MIN_VIDEO_SECONDS)}).`
                    : `● Recording ${formatTime(seconds)} / ${formatTime(RECORDING_MAX_SECONDS)}`
                        + ` · ${formatSize(recordedBytes)} / ${formatSize(RECORDING_MAX_BYTES)}`;
                if (seconds >= RECORDING_MAX_SECONDS) stopAt('time');
            };
            tick();
            timer = setInterval(tick, 500);
            recordingStatus.hidden = false;
            // While recording, Stop is the main action: show it as primary and
            // hide Capture photo (it cannot be used mid-recording).
            recordButton.textContent = 'Stop recording';
            recordButton.classList.remove('secondary');
            captureButton.hidden = true;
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
    // 720p: sharp enough to read a scene, and light at the recording bitrate.
    const video = { facingMode: 'environment', width: { ideal: RECORDING_WIDTH }, height: { ideal: RECORDING_HEIGHT } };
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
