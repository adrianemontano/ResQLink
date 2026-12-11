<?php

namespace App\Http\Controllers\Dispatcher;

use App\Http\Controllers\Controller;
use App\Http\Responses\IncidentMediaResponse;
use App\Models\Incident;
use App\Models\IncidentPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentPhotoController extends Controller
{
    /**
     * Securely send an incident photo or video to authenticated dispatchers and
     * admins, with Range support so videos stream instead of downloading whole.
     */
    public function show(Incident $incident, IncidentPhoto $photo): BinaryFileResponse
    {
        if ($photo->incident_id !== $incident->id) {
            abort(404);
        }
        abort_unless(auth()->user()?->hasRole(['dispatcher', 'admin']), 403);
        if (! Storage::disk('local')->exists($photo->file_path)) {
            abort(404, 'Photo file not found on disk.');
        }

        return IncidentMediaResponse::inline($photo);
    }

    /**
     * Download the incident photo.
     */
    public function download(Incident $incident, IncidentPhoto $photo): StreamedResponse
    {
        if ($photo->incident_id !== $incident->id) {
            abort(404);
        }
        abort_unless(auth()->user()?->hasRole(['dispatcher', 'admin']), 403);

        return Storage::disk('local')->download(
            $photo->file_path,
            $photo->original_name ?? "incident-{$incident->id}-photo.jpg",
        );
    }
}
