<?php

namespace App\Http\Controllers\Volunteer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\UpdateIncidentRequest;
use App\Models\Incident;
use App\Services\IncidentPhotoService;
use App\Services\IncidentSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function create(): View
    {
        return view('volunteer.incidents.create');
    }

    public function store(
        StoreIncidentRequest $request,
        IncidentSubmissionService $submissionService,
    ): RedirectResponse {
        $incident = $submissionService->submit($request->validated(), $request->user());
        $reference = 'INC-'.str_pad((string) $incident->getKey(), 4, '0', STR_PAD_LEFT);

        return redirect()->route('volunteer.incidents.create')
            ->with('success', "Incident {$reference} was submitted successfully.")
            ->with('incident', [
                'id' => $incident->getKey(),
                'status' => $incident->status,
                'severity' => $incident->severity,
            ]);
    }

    public function index(): View
    {
        $requestedPerPage = request()->query('per_page');
        $perPage = in_array($requestedPerPage, ['10', '25', '50'], true)
            ? (int) $requestedPerPage
            : 10;
        $user = Auth::user();
        abort_unless($user?->hasRole('volunteer'), 403);
        $incidents = Incident::query()
            ->where(function ($query) use ($user): void {
                $query->where('volunteer_id', $user->getKey())
                    ->orWhere('reported_by', $user->getKey());
            })
            ->latest('reported_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('volunteer.incidents.index', compact('incidents', 'perPage'));
    }

    /**
     * Read-only details of one of the volunteer's own reports, with an Edit button.
     */
    public function show(Incident $incident): View
    {
        $this->verifyVolunteerOwnsIncident($incident);
        $incident->load('photos');

        return view('volunteer.incidents.show', compact('incident'));
    }

    public function edit(Incident $incident): View
    {
        $this->verifyVolunteerOwnsIncident($incident);
        $incident->load('photos');

        return view('volunteer.incidents.edit', compact('incident'));
    }

    public function update(
        UpdateIncidentRequest $request,
        Incident $incident,
        IncidentPhotoService $photoService,
    ): RedirectResponse {
        $this->verifyVolunteerOwnsIncident($incident);

        $data = $request->validated();
        $photo = $data['photo'] ?? null;
        $mediaFiles = $data['media'] ?? [];
        unset($data['photo'], $data['media']);

        DB::transaction(function () use ($incident, $data, $photo, $mediaFiles, $photoService): void {
            $incident->update($data);

            // Uploads are only ever added, never replacing earlier evidence. The
            // camera photo is accepted only when the report has none yet.
            $photoService->attachAll($incident, [$photo, ...(is_array($mediaFiles) ? $mediaFiles : [])]);
        });

        return redirect()->route('volunteer.incidents.show', $incident)
            ->with('status', 'Incident report updated successfully.');
    }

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
