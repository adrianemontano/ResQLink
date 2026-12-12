<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerDocument;
use App\Models\VolunteerProfile;
use App\Services\ProfilePictureStorage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = $request->query('role', 'all');
        $statusFilter = $request->query('status', 'all');
        $verificationFilter = $request->query('verification', 'all');
        $requestedSearch = $request->query('search', '');
        $search = is_string($requestedSearch) ? trim($requestedSearch) : '';
        $requestedPerPage = $request->query('per_page');
        $perPage = in_array($requestedPerPage, ['10', '25', '50'], true)
            ? (int) $requestedPerPage
            : 10;
        $allowedFilters = ['all', 'admin', 'barangay-responder', 'dispatcher'];
        $roleFilter = in_array($roleFilter, $allowedFilters, true) ? $roleFilter : 'all';
        $statusFilter = in_array($statusFilter, ['all', 'active', 'inactive'], true) ? $statusFilter : 'all';
        $verificationFilter = in_array($verificationFilter, ['all', 'pending', 'verified'], true)
            ? $verificationFilter
            : 'all';

        $query = User::query()
            ->with(['role', 'volunteerProfile'])
            ->whereHas('role', fn ($query) => $query->whereIn('name', ['admin', 'dispatcher', 'volunteer']));

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                if (Schema::hasColumn('users', 'name')) {
                    $query->where('name', 'like', '%'.$search.'%');
                } else {
                    $query->where('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%');
                }

                $query->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $roleMap = [
            'admin' => 'admin',
            'barangay-responder' => 'volunteer',
            'dispatcher' => 'dispatcher',
        ];

        if ($roleFilter !== 'all' && isset($roleMap[$roleFilter])) {
            $query->whereRelation('role', 'name', $roleMap[$roleFilter]);
        }

        if ($statusFilter !== 'all') {
            $query->where('is_active', $statusFilter === 'active');
        }

        if ($verificationFilter !== 'all') {
            $query->whereHas('volunteerProfile', fn ($query) => $query->where('verification_status', $verificationFilter));
        }

        if (Schema::hasColumn('users', 'name')) {
            $query->orderBy('name');
        } else {
            $query->orderBy('first_name')->orderBy('last_name');
        }

        $users = $query->paginate($perPage)->appends([
            'search' => $search === '' ? null : $search,
            'role' => $roleFilter === 'all' ? null : $roleFilter,
            'status' => $statusFilter === 'all' ? null : $statusFilter,
            'verification' => $verificationFilter === 'all' ? null : $verificationFilter,
            'per_page' => $perPage,
        ]);

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'verificationFilter' => $verificationFilter,
            'perPage' => $perPage,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => $this->manageableRoles(),
        ]);
    }

    public function store(StoreUserRequest $request, ProfilePictureStorage $pictureStorage): RedirectResponse
    {
        $data = $request->validated();
        $profilePicture = $request->file('profile_picture');
        unset($data['profile_picture'], $data['remove_profile_picture']);
        $data['is_active'] = $request->boolean('is_active');
        $data['must_change_password'] = true;
        $data['password_changed_at'] = null;
        $this->normalizeNameFields($data);

        $role = Role::query()->findOrFail($data['role_id']);
        $barangay = $data['barangay'] ?? null;
        $documentUploads = $data['documents'] ?? [];
        unset($data['barangay'], $data['documents']);

        // Store the profile picture first (nick); removed again if account creation fails.
        $picturePath = $profilePicture ? $pictureStorage->store($profilePicture) : null;
        if ($picturePath !== null) {
            $data['profile_picture_path'] = $picturePath;
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($data, $role, $barangay, $documentUploads, &$storedPaths): void {
                $user = User::query()->create($data);

                if ($role->name !== 'volunteer') {
                    return;
                }

                $profile = VolunteerProfile::query()->create([
                    'user_id' => $user->id,
                    'barangay' => $barangay,
                    'verification_status' => 'pending',
                ]);

                foreach ($documentUploads as $documentType => $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $filePath = $file->store('volunteer-documents', VolunteerDocument::DISK);
                    if (! is_string($filePath)) {
                        throw new RuntimeException('Unable to store the uploaded volunteer document.');
                    }

                    $storedPaths[] = $filePath;
                    VolunteerDocument::query()->create([
                        'volunteer_profile_id' => $profile->getKey(),
                        'document_type' => $documentType,
                        'file_path' => $filePath,
                        'original_filename' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'review_status' => 'pending',
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk(VolunteerDocument::DISK)->delete($storedPaths);
            }

            $pictureStorage->delete($picturePath);
            throw $exception;
        }

        return redirect()->route('admin.users.index')->with('status', 'User account created.');
    }

    public function edit(User $user): View
    {
        $this->abortUnlessManageable($user);

        return view('admin.users.edit', [
            'managedUser' => $user->load(['role', 'volunteerProfile.documents.reviewer']),
            'roles' => $this->manageableRoles(),
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        ProfilePictureStorage $pictureStorage,
    ): RedirectResponse
    {
        $this->abortUnlessManageable($user);

        $data = $request->validated();
        $profilePicture = $request->file('profile_picture');
        $removeProfilePicture = $request->boolean('remove_profile_picture');
        unset($data['profile_picture'], $data['remove_profile_picture']);
        $data['is_active'] = $request->boolean('is_active');
        $this->normalizeNameFields($data);

        $role = Role::query()->findOrFail($data['role_id']);

        if ($user->is($request->user()) && (! $data['is_active'] || $role->name !== 'admin')) {
            throw ValidationException::withMessages([
                'account' => 'You cannot deactivate your own account or remove your own admin role.',
            ]);
        }

        $barangay = $data['barangay'] ?? $user->volunteerProfile?->barangay;
        unset($data['barangay']);

        $pictureStorage->updateUserWithPicture(
            $user,
            $data,
            $profilePicture,
            $removeProfilePicture,
            function (User $savedUser) use ($role, $barangay): void {
                if ($role->name === 'volunteer') {
                    $savedUser->volunteerProfile()->updateOrCreate(
                        [],
                        [
                            'barangay' => $barangay,
                            'verification_status' => $savedUser->volunteerProfile?->verification_status ?? 'pending',
                        ],
                    );
                } else {
                    $savedUser->volunteerProfile()->delete();
                }
            },
        );

        return redirect()->route('admin.users.index')->with('status', 'User account updated.');
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $this->abortUnlessManageable($user);

        $user->update([
            'password' => $request->validated('password'),
            'must_change_password' => true,
            'password_changed_at' => null,
        ]);
        $user->tokens()->delete();

        return redirect()->route('admin.users.edit', $user)->with('status', 'Password reset.');
    }

    public function toggleActivation(User $user): RedirectResponse
    {
        $this->abortUnlessManageable($user);

        if ($user->is(request()->user()) && $user->is_active) {
            throw ValidationException::withMessages(['account' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('admin.users.index')->with('status', 'User activation updated.');
    }

    public function toggleVerification(User $user): RedirectResponse
    {
        $this->abortUnlessManageable($user);
        abort_unless($user->hasRole('volunteer') && $user->volunteerProfile, 404);
        $profile = $user->volunteerProfile;
        $verified = $profile->verification_status !== 'verified';
        if ($verified && ! $profile->hasApprovedRequiredDocuments()) {
            throw ValidationException::withMessages([
                'verification' => 'Approve all required volunteer documents before verifying this account.',
            ]);
        }

        $profile->update([
            'verification_status' => $verified ? 'verified' : 'pending',
            'verified_at' => $verified ? now() : null,
        ]);

        return back()->with('status', 'Barangay Responder verification updated.');
    }

    /**
     * @return Collection<int, Role>
     */
    private function manageableRoles()
    {
        return Role::query()
            ->whereIn('name', ['admin', 'dispatcher', 'volunteer'])
            ->orderBy('name')
            ->get();
    }

    private function abortUnlessManageable(User $user): void
    {
        abort_unless($user->hasRole(['admin', 'dispatcher', 'volunteer']), 404);
    }

    /** @param array<string, mixed> $data */
    private function normalizeNameFields(array &$data): void
    {
        if (! isset($data['first_name']) && isset($data['name'])) {
            $nameParts = explode(' ', trim((string) $data['name']), 2);
            $data['first_name'] = $nameParts[0] ?? '';
            $data['last_name'] = $nameParts[1] ?? null;
        }

        $data['first_name'] = trim((string) ($data['first_name'] ?? ''));
        $data['last_name'] = trim((string) ($data['last_name'] ?? ''));

        if (Schema::hasColumn('users', 'middle_name')) {
            $data['middle_name'] = isset($data['middle_name']) && trim((string) $data['middle_name']) !== ''
                ? trim((string) $data['middle_name'])
                : null;
        } else {
            unset($data['middle_name']);
        }

        if (Schema::hasColumn('users', 'suffix')) {
            $data['suffix'] = isset($data['suffix']) && trim((string) $data['suffix']) !== ''
                ? trim((string) $data['suffix'])
                : null;
        } else {
            unset($data['suffix']);
        }

        if (Schema::hasColumn('users', 'name')) {
            $data['name'] = implode(' ', array_filter([
                $data['first_name'],
                $data['middle_name'] ?? null,
                $data['last_name'],
                $data['suffix'] ?? null,
            ], fn ($part) => $part !== null && $part !== ''));

            return;
        }

        unset($data['name']);
    }
}



