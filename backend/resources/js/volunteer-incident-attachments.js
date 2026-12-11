/**
 * Checks incident attachments before upload so a report never gets too heavy:
 *  - at most 5 additional files, each up to 25 MB (videos up to 15 MB and at
 *    least MIN_VIDEO_SECONDS long, so accidental half-second clips are refused);
 *  - at most MAX_VIDEOS_PER_REPORT videos per report, counting the photo/video
 *    field and, on Edit Incident, videos already attached;
 *  - at most MAX_REPORT_BYTES in total, counting attachments already saved.
 * Submit stays disabled while a limit is exceeded. The server enforces the
 * same limits (App\Http\Requests\Concerns\LimitsIncidentMedia).
 */
import { formatSize, isVideoFile, MAX_FILE_BYTES, MAX_REPORT_BYTES, MAX_VIDEO_BYTES, MAX_VIDEOS_PER_REPORT, MIN_VIDEO_SECONDS, videoDuration } from './incident-media-limits';

const MAX_FILE_COUNT = 5;

/** Measured video lengths (seconds, or null if unknown), so each file is measured once. */
const durations = new WeakMap();

export function bindIncidentAttachmentValidation() {
    document.querySelectorAll('[data-incident-media]').forEach(bindAttachmentField);
}

function bindAttachmentField(input) {
    const form = input.form;
    const submitButton = form?.querySelector('[data-submit-incident]');
    const message = form?.querySelector('[data-media-validation]');
    const clearButton = form?.querySelector('[data-clear-media]');
    if (!form || !submitButton || !message) return;

    const existingVideos = Number(input.dataset.existingVideos || 0);
    const existingBytes = Number(input.dataset.existingBytes || 0);
    const photoInput = form.querySelector('[data-photo-input]');

    const updateValidation = () => {
        const files = [...input.files];
        const photo = photoInput?.files?.[0];
        const all = photo ? [photo, ...files] : files;
        const oversizedFiles = files.filter((file) => file.size > (isVideoFile(file) ? MAX_VIDEO_BYTES : MAX_FILE_BYTES));
        const videos = files.filter(isVideoFile);
        const unmeasured = videos.filter((file) => !durations.has(file));
        unmeasured.forEach((file) => {
            durations.set(file, undefined);
            videoDuration(file).then((seconds) => { durations.set(file, seconds); updateValidation(); });
        });
        const measuring = videos.some((file) => durations.get(file) === undefined);
        const tooShort = videos.filter((file) => {
            const seconds = durations.get(file);
            return typeof seconds === 'number' && seconds < MIN_VIDEO_SECONDS;
        });
        const videoCount = existingVideos + all.filter(isVideoFile).length;
        const totalBytes = existingBytes + all.reduce((sum, file) => sum + file.size, 0);
        const errors = [];

        if (files.length > MAX_FILE_COUNT) {
            errors.push(`Choose no more than ${MAX_FILE_COUNT} additional files.`);
        }
        if (oversizedFiles.length > 0) {
            const names = oversizedFiles.slice(0, 3).map((file) => file.name).join(', ');
            const remaining = oversizedFiles.length - 3;
            const more = remaining > 0 ? ` and ${remaining} more` : '';
            errors.push(`Too large (photos up to ${formatSize(MAX_FILE_BYTES)}, videos up to ${formatSize(MAX_VIDEO_BYTES)}): ${names}${more}. Choose smaller files or clear the selection.`);
        }
        if (tooShort.length > 0) {
            errors.push(`Videos must be at least ${MIN_VIDEO_SECONDS} seconds long: ${tooShort.slice(0, 3).map((file) => file.name).join(', ')}.`);
        }
        if (videoCount > MAX_VIDEOS_PER_REPORT) {
            errors.push(`A report can include at most ${MAX_VIDEOS_PER_REPORT} videos (this one has ${videoCount}). Remove a video or add photos instead.`);
        }
        if (totalBytes > MAX_REPORT_BYTES) {
            errors.push(`Attachments must total ${formatSize(MAX_REPORT_BYTES)} or less (these add up to ${formatSize(totalBytes)}).`);
        }

        message.textContent = errors.length ? errors.join(' ') : (measuring ? 'Checking video length...' : '');
        message.hidden = !message.textContent;
        input.setAttribute('aria-invalid', String(errors.length > 0));
        submitButton.disabled = errors.length > 0 || measuring;
        if (clearButton) clearButton.hidden = files.length === 0;

        return errors.length === 0 && !measuring;
    };

    input.addEventListener('change', updateValidation);
    // The photo/video field swaps its file from script and announces it.
    form.addEventListener('incident-media-change', updateValidation);
    clearButton?.addEventListener('click', () => {
        input.value = '';
        updateValidation();
        input.focus();
    });
    form.addEventListener('submit', (event) => {
        if (updateValidation()) return;
        event.preventDefault();
        input.focus();
    });

    updateValidation();
}
