/**
 * Volunteer incident photo or video: camera capture, preview, and in-browser
 * resizing of photos.
 *
 * The camera input (capture="environment") is the one submitted as `photo`.
 * A gallery pick is copied into it, so the server always receives one file.
 * Photos larger than the limits below are re-encoded as JPEG, because phone
 * camera photos are often 3–10 MB. Videos are sent as they are: at least 3 seconds and at most 15 MB.
 *
 * The form's "Additional photos or videos" field ([data-additional-media]) is
 * hidden until this first photo or video is added.
 */
import { captureFromWebcam, shouldUseWebcam } from './volunteer-incident-webcam';
import { confirmAction } from './volunteer-confirm';
import { formatSize, MAX_VIDEO_BYTES, MIN_VIDEO_SECONDS, RECORDING_MAX_BYTES, RECORDING_MAX_SECONDS, videoDuration } from './incident-media-limits';

const MAX_DIMENSION = 1920;
const TARGET_BYTES = 1.5 * 1024 * 1024;
const JPEG_QUALITIES = [0.85, 0.7, 0.55];
const IMAGE_TYPES = ['image/jpeg', 'image/png'];
const VIDEO_TYPES = ['video/mp4', 'video/webm', 'video/quicktime'];

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-incident-photo]').forEach(initializePhotoField);
});

function initializePhotoField(field) {
    const input = field.querySelector('[data-photo-input]');
    const gallery = field.querySelector('[data-photo-gallery]');
    const empty = field.querySelector('[data-photo-empty]');
    const preview = field.querySelector('[data-photo-preview]');
    const previewImage = field.querySelector('[data-photo-preview-image]');
    const previewVideo = field.querySelector('[data-photo-preview-video]');
    const fileName = field.querySelector('[data-photo-name]');
    const status = field.querySelector('[data-photo-status]');
    const additionalMedia = field.closest('form')?.querySelector('[data-additional-media]');
    let previewUrl = null;

    // Shown once a photo or video is added, and kept open while it holds files of its own.
    const updateAdditionalMedia = () => {
        if (!additionalMedia) return;
        const hasExtras = [...additionalMedia.querySelectorAll('input[type="file"]')].some((extra) => extra.files?.length);
        additionalMedia.hidden = !input.files?.length && !hasExtras && !additionalMedia.hasAttribute('data-has-errors');
    };

    const setStatus = (message) => {
        status.textContent = message;
        status.hidden = !message;
    };

    const showPreview = (file) => {
        // Let the per-report attachment check recount (files set from script fire no change event).
        input.dispatchEvent(new Event('incident-media-change', { bubbles: true }));
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = file ? URL.createObjectURL(file) : null;
        const isVideo = Boolean(file?.type.startsWith('video/'));
        previewImage.hidden = isVideo;
        previewVideo.hidden = !isVideo;
        previewImage.src = file && !isVideo ? previewUrl : '';
        if (isVideo) previewVideo.src = previewUrl;
        else previewVideo.removeAttribute('src');
        fileName.textContent = file ? `${file.name} - ${formatSize(file.size)}` : '';
        preview.hidden = !file;
        empty.hidden = Boolean(file);
        updateAdditionalMedia();
    };

    const rejectFile = (message) => {
        input.value = '';
        showPreview(null);
        setStatus(message);
    };

    const usePhoto = async (file) => {
        if (!file) return;
        if (VIDEO_TYPES.includes(file.type)) {
            if (file.size === 0) return rejectFile('The video could not be recorded. Please try again.');
            if (file.size > MAX_VIDEO_BYTES) {
                return rejectFile(`This video is ${formatSize(file.size)}. Videos must be ${formatSize(MAX_VIDEO_BYTES)} or smaller, so record a shorter one (about 12 seconds on most phones).`);
            }
            setStatus('Checking video length...');
            const seconds = await videoDuration(file);
            if (seconds !== null && seconds < MIN_VIDEO_SECONDS) {
                return rejectFile(`This video is only ${seconds.toFixed(1)} seconds long. Videos must be at least ${MIN_VIDEO_SECONDS} seconds.`);
            }
            setInputFile(input, file);
            showPreview(file);
            setStatus('');
            return;
        }
        if (!IMAGE_TYPES.includes(file.type)) {
            return rejectFile('Please choose a photo (JPEG or PNG) or a video (MP4, MOV or WEBM).');
        }

        setStatus('Preparing photo...');
        const prepared = await resizeIfNeeded(file);
        setInputFile(input, prepared);
        showPreview(prepared);
        setStatus('');
    };
    additionalMedia?.addEventListener('change', updateAdditionalMedia);
    updateAdditionalMedia();

    input.addEventListener('change', () => usePhoto(input.files[0]));
    gallery.addEventListener('change', () => {
        usePhoto(gallery.files[0]);
        gallery.value = '';
    });

    // Laptops and desktops: open the in-page webcam instead of a file picker.
    const modal = field.querySelector('[data-camera-modal]');
    field.querySelectorAll('[data-photo-take]').forEach((trigger) => {
        trigger.addEventListener('click', async (event) => {
            if (!modal || !shouldUseWebcam()) return;
            event.preventDefault();
            try {
                const photo = await captureFromWebcam(modal);
                if (photo) await usePhoto(photo);
                if (photo?.limitReached === 'size') {
                    setStatus(`Recording stopped automatically at the ${formatSize(RECORDING_MAX_BYTES)} video limit.`);
                } else if (photo?.limitReached === 'time') {
                    setStatus(`Recording stopped automatically at the ${RECORDING_MAX_SECONDS}-second limit.`);
                }
            } catch (error) {
                // No webcam or access denied: fall back to the file picker and say why.
                console.warn('Webcam unavailable; falling back to the file picker.', error);
                setStatus('No camera is available or access was blocked, so choose a photo or video file instead.');
                input.click();
            }
        });
    });

    field.querySelector('[data-photo-remove]').addEventListener('click', async () => {
        const isVideo = Boolean(input.files?.[0]?.type.startsWith('video/'));
        const confirmed = await confirmAction({
            title: isVideo ? 'Remove this video?' : 'Remove this photo?',
            message: `The ${isVideo ? 'video' : 'photo'} will not be sent with your report. Additional photos or videos you picked are kept.`,
            confirmLabel: 'Yes, remove',
        });
        if (!confirmed) return;
        input.value = '';
        showPreview(null);
        setStatus('');
    });
}

async function resizeIfNeeded(file) {
    try {
        const image = await loadImage(file);
        const scale = Math.min(1, MAX_DIMENSION / Math.max(image.width, image.height));
        if (scale === 1 && file.size <= TARGET_BYTES && ['image/jpeg', 'image/png'].includes(file.type)) {
            return file;
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        let blob = null;
        for (const quality of JPEG_QUALITIES) {
            blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
            if (!blob || blob.size <= TARGET_BYTES) break;
        }
        if (!blob) return file;

        const name = file.name.replace(/\.[^.]+$/, '') || 'incident-photo';
        return new File([blob], `${name}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
    } catch (error) {
        console.warn('Photo could not be resized; using the original file.', error);
        return file;
    }
}

function loadImage(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(url);
            resolve(image);
        };
        image.onerror = (error) => {
            URL.revokeObjectURL(url);
            reject(error);
        };
        image.src = url;
    });
}

function setInputFile(input, file) {
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
}

