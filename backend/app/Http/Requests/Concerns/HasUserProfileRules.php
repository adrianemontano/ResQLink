<?php

namespace App\Http\Requests\Concerns;

trait HasUserProfileRules
{
    /** @return array<string, array<int, mixed>> */
    protected function userProfileRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:75'],
            'middle_name' => ['nullable', 'string', 'max:75'],
            'last_name' => ['required', 'string', 'max:75'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'remove_profile_picture' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'profile_picture.image' => 'The profile picture must be a supported image.',
            'profile_picture.mimes' => 'The profile picture must be JPG, JPEG, PNG, or WebP.',
            'profile_picture.max' => 'The profile picture must not exceed 20 MB.',
        ];
    }
}

