<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewVolunteerDocumentRequest;
use App\Http\Requests\Admin\StoreVolunteerDocumentRequest;
use App\Models\User;
use App\Models\VolunteerDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VolunteerDocumentController extends Controller
{
    public function store(StoreVolunteerDocumentRequest $request, User $user): RedirectResponse
    {
        $file = $request->file('document');

        VolunteerDocument::query()->create([
            'volunteer_profile_id' => $user->volunteerProfile->getKey(),
            'document_type' => $request->validated('document_type'),
            'file_path' => $file->store('volunteer-documents', VolunteerDocument::DISK),
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
        ]);

        if ($user->volunteerProfile->verification_status === 'verified') {
            $user->volunteerProfile()->update([
                'verification_status' => 'pending',
                'verified_at' => null,
            ]);
        }

        return back()->with('status', 'Volunteer document uploaded.');
    }

    public function show(User $user, VolunteerDocument $document): StreamedResponse
    {
        $this->abortUnlessOwnedBy($user, $document);

        $disk = Storage::disk(VolunteerDocument::DISK);
        abort_unless($disk->exists($document->file_path), 404);

        return $disk->download(
            $document->file_path,
            $document->original_filename ?? basename($document->file_path),
        );
    }

    public function reviewShow(User $user, VolunteerDocument $document): View
    {
        $this->abortUnlessOwnedBy($user, $document);

        return view('admin.users.documents.review', [
            'managedUser' => $user,
            'document' => $document->load('reviewer'),
        ]);
    }

    public function preview(User $user, VolunteerDocument $document): StreamedResponse
    {
        $this->abortUnlessOwnedBy($user, $document);

        $previewableTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        abort_unless(in_array($document->mime_type, $previewableTypes, true), 415);

        $disk = Storage::disk(VolunteerDocument::DISK);
        abort_unless($disk->exists($document->file_path), 404);

        return $disk->response(
            $document->file_path,
            $document->original_filename ?? basename($document->file_path),
            [
                'Content-Type' => $document->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    public function review(ReviewVolunteerDocumentRequest $request, User $user, VolunteerDocument $document): RedirectResponse
    {
        $this->abortUnlessOwnedBy($user, $document);

        $reviewStatus = $request->validated('review_status');
        DB::transaction(function () use ($document, $request, $reviewStatus, $user): void {
            $document->update([
                'review_status' => $reviewStatus,
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);

            if ($reviewStatus === 'rejected') {
                $user->volunteerProfile()->update([
                    'verification_status' => 'pending',
                    'verified_at' => null,
                ]);
            }
        });

        return back()->with('status', 'Volunteer document review saved.');
    }

    private function abortUnlessOwnedBy(User $user, VolunteerDocument $document): void
    {
        abort_unless((int) $document->volunteer_profile_id === (int) $user->getKey(), 404);
    }
}
