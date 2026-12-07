<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountRequest;
use App\Services\ProfilePictureStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing(['role', 'volunteerProfile']);

        return view('account.edit', [
            'user' => $user,
            'routePrefix' => $user->role->name,
            'isEditing' => $request->boolean('edit'),
        ]);
    }

    public function update(UpdateAccountRequest $request, ProfilePictureStorage $pictureStorage): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $profilePicture = $request->file('profile_picture');
        $removeProfilePicture = $request->boolean('remove_profile_picture');
        unset($data['profile_picture'], $data['remove_profile_picture']);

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
        } else {
            unset($data['name']);
        }

        $pictureStorage->updateUserWithPicture($user, $data, $profilePicture, $removeProfilePicture);

        return redirect()->route($user->role->name.'.account.edit')
            ->with('status', 'Your profile was updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        if (Hash::check($data['password'], $request->user()->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => 'The new password must be different from your current password.',
            ]);
        }

        $request->user()->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        return redirect()->route($request->user()->role->name.'.account.edit')
            ->with('status', 'Your password was changed.');
    }
}
