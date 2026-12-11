/**
 * Incident photo and video limits, shared by the camera, the photo field, and
 * the additional-media picker. The server enforces the same per-file and
 * per-report limits (StoreIncidentRequest / UpdateIncidentRequest and
 * App\Http\Requests\Concerns\LimitsIncidentMedia), so keep both in step.
 *
 * Why these numbers (see docs/implementation/incident-reporting-feature.md):
 * phone cameras record about 60 MB per minute at 1080p, so 15 MB is roughly
 * 12–15 seconds — enough to show a scene, quick to upload on a weak signal,
 * and light to store. Videos shorter than MIN_VIDEO_SECONDS are rejected so
 * accidental half-second clips are not uploaded. The server cannot read video
 * length (no ffprobe), so the minimum is checked here and in the recorder.
 */
const MB = 1024 * 1024;

/** Largest single file the server accepts (photos are resized well below this). */
export const MAX_FILE_BYTES = 25 * MB;

/** Largest single video, and the shortest one worth uploading. */
export const MAX_VIDEO_BYTES = 15 * MB;
export const MIN_VIDEO_SECONDS = 3;

/** Videos allowed on one report (the photo/video field plus extra media). */
export const MAX_VIDEOS_PER_REPORT = 2;

/** All attachments on one report together. */
export const MAX_REPORT_BYTES = 100 * MB;

/** In-page webcam recording (laptops and desktops): whichever limit comes first. */
export const RECORDING_MAX_SECONDS = 30;
// Stops just under MAX_VIDEO_BYTES: data arrives once a second, so the final
// chunk can overshoot the stop point by up to one second of video.
export const RECORDING_MAX_BYTES = 14 * MB;
export const RECORDING_BITS_PER_SECOND = 2_500_000;
export const RECORDING_WIDTH = 1280;
export const RECORDING_HEIGHT = 720;

export function isVideoFile(file) {
    return Boolean(file) && (String(file.type).startsWith('video/') || /\.(mp4|mov|webm)$/i.test(file.name || ''));
}

export function formatSize(bytes) {
    return bytes >= MB ? `${(bytes / MB).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

/**
 * Length of a video file in seconds, or null if the browser cannot tell.
 * Recordings from the in-page webcam carry `durationSeconds`. Chrome's own
 * WEBM recordings report an infinite duration until the player seeks past the
 * end, so that case seeks far ahead to learn the real length.
 */
export function videoDuration(file) {
    if (Number.isFinite(file?.durationSeconds)) return Promise.resolve(file.durationSeconds);

    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const video = document.createElement('video');
        let settled = false;
        const done = (value) => {
            if (settled) return;
            settled = true;
            clearTimeout(timer);
            video.removeAttribute('src');
            video.load();
            URL.revokeObjectURL(url);
            resolve(Number.isFinite(value) && value > 0 ? value : null);
        };
        const timer = setTimeout(() => done(null), 5000);
        video.preload = 'metadata';
        video.muted = true;
        video.onerror = () => done(null);
        video.onloadedmetadata = () => {
            if (Number.isFinite(video.duration)) return done(video.duration);
            video.ondurationchange = () => { if (Number.isFinite(video.duration)) done(video.duration); };
            video.currentTime = Number.MAX_SAFE_INTEGER;
        };
        video.src = url;
    });
}
