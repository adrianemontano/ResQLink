<?php

namespace App\Http\Controllers\Volunteer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Volunteer\Concerns\AuthorizesVolunteerIncident;
use App\Models\Incident;
use App\Models\IncidentPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams an incident photo back to the volunteer who reported the incident,
 * so they can see it on the Edit Incident page. Read-only.
 */
class IncidentPhotoController extends Controller
{
    use AuthorizesVolunteerIncident;

    public function show(Incident $incident, IncidentPhoto $photo): StreamedResponse
    {
        $this->authorizePhoto($incident, $photo);

        return Storage::disk('local')->response(
            $photo->file_path,
            $photo->original_name ?? 'incident-photo.jpg',
            ['Content-Type' => $photo->mime_type ?: 'image/jpeg'],
        );
    }

    public function download(Incident $incident, IncidentPhoto $photo): StreamedResponse
    {
        $this->authorizePhoto($incident, $photo);

        return Storage::disk('local')->download(
            $photo->file_path,
            $photo->original_name ?? "incident-{$incident->id}-photo.jpg",
        );
    }

    private function authorizePhoto(Incident $incident, IncidentPhoto $photo): void
    {
        abort_if($photo->incident_id !== $incident->id, 404);
        $this->verifyVolunteerOwnsIncident($incident);
        abort_unless(Storage::disk('local')->exists($photo->file_path), 404, 'Photo file not found on disk.');
    }
}
