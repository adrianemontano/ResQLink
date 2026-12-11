/**
 * Incident photo and video limits, shared by the camera, the photo field, and
 * the additional-media picker. The server enforces the same per-file and
 * per-report limits (StoreIncidentRequest / UpdateIncidentRequest and
 * App\Http\Requests\Concerns\LimitsIncidentMedia), so keep both in step.
 *
 * Why these numbers (see docs/implementation/incident-reporting-feature.md):
 * phone cameras record about 60 MB per minute at 1080p, so 25 MB is roughly
 * 20–30 seconds — enough to show a scene without overloading the system.
 */
const MB = 1024 * 1024;

/** Largest single photo or video the server accepts. */
export const MAX_FILE_BYTES = 25 * MB;

/** Videos allowed on one report (the photo/video field plus extra media). */
export const MAX_VIDEOS_PER_REPORT = 2;

/** All attachments on one report together. */
export const MAX_REPORT_BYTES = 100 * MB;

/** In-page webcam recording (laptops and desktops): whichever limit comes first. */
export const RECORDING_MAX_SECONDS = 30;
export const RECORDING_MAX_BYTES = 15 * MB;
export const RECORDING_BITS_PER_SECOND = 2_500_000;
export const RECORDING_WIDTH = 1280;
export const RECORDING_HEIGHT = 720;

export function isVideoFile(file) {
    return Boolean(file) && (String(file.type).startsWith('video/') || /\.(mp4|mov|webm)$/i.test(file.name || ''));
}

export function formatSize(bytes) {
    return bytes >= MB ? `${(bytes / MB).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}
