<?php

namespace App\Http\Controllers\Volunteer\Concerns;

use App\Models\Incident;
use Illuminate\Support\Facades\Auth;

/**
 * Limits volunteer incident actions (edit, update, viewing photos) to the
 * volunteer who reported the incident.
 */
trait AuthorizesVolunteerIncident
{
    protected function verifyVolunteerOwnsIncident(Incident $incident): void
    {
        $user = Auth::user();

        if (! $user?->hasRole('volunteer')
            || $incident->volunteer_id !== $user->id
        ) {
            abort(403, 'Unauthorized action.');
        }
    }
}
