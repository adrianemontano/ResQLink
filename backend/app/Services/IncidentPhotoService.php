<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentPhoto;
use Illuminate\Http\UploadedFile;

/**
 * Stores an uploaded incident photo on the private local disk and records it
 * against the incident. Shared by incident submission and volunteer editing.
 */
class IncidentPhotoService
{
    public function attach(Incident $incident, UploadedFile $photo): IncidentPhoto
    {
        $path = $photo->store('incident-photos', 'local');

        return $incident->photos()->create([
            'file_path' => $path,
            'original_name' => $photo->getClientOriginalName(),
            'mime_type' => $photo->getMimeType() ?: 'image/jpeg',
            'size' => $photo->getSize(),
        ]);
    }
}
