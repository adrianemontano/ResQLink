<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProfilePictureStorage
{
    public function store(UploadedFile $picture): string
    {
        $path = $picture->store('profile-pictures', 'local');

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store the profile picture.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Persist user attribute changes alongside an optional profile picture upload or removal.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateUserWithPicture(
        User $user,
        array $attributes,
        ?UploadedFile $picture,
        bool $remove,
        ?callable $afterUserSave = null,
    ): void {
        $oldPicturePath = $user->profile_picture_path;
        $newPicturePath = $picture ? $this->store($picture) : null;

        if ($newPicturePath !== null) {
            $attributes['profile_picture_path'] = $newPicturePath;
        } elseif ($remove) {
            $attributes['profile_picture_path'] = null;
        }

        try {
            DB::transaction(function () use ($user, $attributes, $afterUserSave): void {
                $user->update($attributes);

                if ($afterUserSave !== null) {
                    $afterUserSave($user);
                }
            });
        } catch (Throwable $exception) {
            $this->delete($newPicturePath);
            throw $exception;
        }

        if (array_key_exists('profile_picture_path', $attributes) && $oldPicturePath !== $attributes['profile_picture_path']) {
            $this->delete($oldPicturePath);
        }
    }
}
