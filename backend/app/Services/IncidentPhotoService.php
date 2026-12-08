<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentPhoto;
use Illuminate\Http\UploadedFile;

/**
 * Stores uploaded incident photos and videos on the private local disk and
 * records them against the incident. Shared by incident submission and
 * volunteer editing.
 */
class IncidentPhotoService
{
    public function attach(Incident $incident, UploadedFile $file): IncidentPhoto
    {
        $mime = $file->getMimeType() ?: 'image/jpeg';
        $path = $file->store('incident-photos', 'local');

        return $incident->photos()->create([
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'media_type' => str_starts_with($mime, 'video/') ? 'video' : 'image',
            'size' => $file->getSize(),
        ]);
    }

    /**
     * Attach every uploaded file in the list, skipping anything that is not an upload.
     *
     * @param  iterable<mixed>|null  $files
     */
    public function attachAll(Incident $incident, ?iterable $files): void
    {
        foreach ($files ?? [] as $file) {
            if ($file instanceof UploadedFile) {
                $this->attach($incident, $file);
            }
        }
    }
}
