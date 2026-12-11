<?php

namespace App\Http\Requests\Concerns;

use App\Models\IncidentPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/**
 * Limits on incident attachments, on top of the per-file rules (25 MB each, up
 * to 5 extra files plus the photo or video):
 *  - each video at most MAX_VIDEO_BYTES (the browser also refuses videos
 *    shorter than 3 seconds; the server cannot read video length without
 *    ffprobe);
 *  - at most MAX_VIDEOS_PER_REPORT videos, counting ones already attached;
 *  - at most MAX_REPORT_BYTES in total, counting ones already attached.
 * The same numbers are used in the browser (resources/js/incident-media-limits.js).
 */
trait LimitsIncidentMedia
{
    public const MAX_VIDEO_BYTES = 15 * 1024 * 1024;

    public const MAX_VIDEOS_PER_REPORT = 2;

    public const MAX_REPORT_BYTES = 100 * 1024 * 1024;

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $uploads = array_values(array_filter(
                [$this->file('photo'), ...((array) $this->file('media', []))],
                fn ($file): bool => $file instanceof UploadedFile && $file->isValid(),
            ));
            $existing = $this->existingIncidentMedia();

            $isVideo = fn (UploadedFile $file): bool => str_starts_with((string) $file->getMimeType(), 'video/');
            $photo = $this->file('photo');
            foreach ($uploads as $file) {
                if ($isVideo($file) && $file->getSize() > self::MAX_VIDEO_BYTES) {
                    $validator->errors()->add($file === $photo ? 'photo' : 'media', sprintf(
                        'Videos must be %d MB or smaller (%s is %.1f MB). Record a shorter clip.',
                        self::MAX_VIDEO_BYTES / 1024 / 1024,
                        $file->getClientOriginalName(),
                        $file->getSize() / 1024 / 1024,
                    ));
                }
            }

            $newVideos = count(array_filter($uploads, $isVideo));
            $videoCount = $newVideos + $existing->where('media_type', 'video')->count();
            if ($videoCount > self::MAX_VIDEOS_PER_REPORT) {
                $validator->errors()->add('media', sprintf(
                    'A report can include at most %d videos. Remove a video or add photos instead.',
                    self::MAX_VIDEOS_PER_REPORT,
                ));
            }

            $totalBytes = array_sum(array_map(fn (UploadedFile $file): int => (int) $file->getSize(), $uploads))
                + (int) $existing->sum('size');
            if ($totalBytes > self::MAX_REPORT_BYTES) {
                $validator->errors()->add('media', sprintf(
                    'Attachments for one report must total %d MB or less (these add up to %.1f MB).',
                    self::MAX_REPORT_BYTES / 1024 / 1024,
                    $totalBytes / 1024 / 1024,
                ));
            }
        });
    }

    /**
     * Attachments already saved on the report; none when creating one.
     *
     * @return Collection<int, IncidentPhoto>
     */
    protected function existingIncidentMedia(): Collection
    {
        return collect();
    }
}
