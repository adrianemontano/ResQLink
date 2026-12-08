<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentHistory;
use App\Models\User;
use App\Notifications\NewIncidentReportedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class IncidentSubmissionService
{
    public function __construct(
        private IncidentSeverityService $severityService,
        private IncidentPhotoService $photoService,
    ) {}

    public function submit(array $data, User $reporter, ?User $volunteer = null): Incident
    {
        $volunteer ??= $reporter->hasRole('volunteer') ? $reporter : null;
        $photo = $data['photo'] ?? null;
        $mediaFiles = $data['media'] ?? [];
        unset($data['photo'], $data['media']);

        $severity = $this->severityService->classify(
            (int) $data['affected_population'],
            (float) $data['impact_radius'],
        );

        $incident = DB::transaction(function () use ($data, $reporter, $volunteer, $severity, $photo, $mediaFiles): Incident {
            $categoryId = DB::table('incident_categories')->where('name', $data['category'])->value('id');
            $severityId = DB::table('severity_levels')->where('name', $severity)->value('id');
            $statusId = DB::table('incident_statuses')->where('name', 'Reported')->value('id');

            $incident = Incident::create([
                ...$data,
                'volunteer_id' => $volunteer?->id,
                'reported_by' => $reporter->id,
                'category_id' => $categoryId,
                'severity_id' => $severityId,
                'status_id' => $statusId,
                'category' => $data['category'],
                'nearest_landmark' => $data['nearest_landmark'],
                'landmark' => $data['nearest_landmark'],
                'persons_count' => $data['affected_population'],
                'severity' => $severity,
                'status' => 'Reported',
                'reported_at' => now(),
            ]);

            IncidentHistory::create([
                'incident_id' => $incident->id,
                'status_id' => $statusId,
                'changed_by' => $reporter->id,
                'notes' => $volunteer
                    ? 'Initial field emergency report submitted by Barangay Responder.'
                    : 'Incident report recorded by Admin.',
                'changed_at' => now(),
            ]);

            // The camera photo first, then any additional photos or videos.
            $this->photoService->attachAll($incident, [$photo, ...(is_array($mediaFiles) ? $mediaFiles : [])]);

            return $incident;
        });

        // Notify all dispatchers and admins of the incoming incident
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['dispatcher', 'admin']))
            ->get();
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NewIncidentReportedNotification($incident));
        }

        return $incident;
    }
}
