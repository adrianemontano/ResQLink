<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class UserAvatarController extends Controller
{
    public function show(User $user): Response
    {
        abort_unless(request()->user()?->canAccessWeb(), 403);
        abort_unless(
            $user->profile_picture_path && Storage::disk('local')->exists($user->profile_picture_path),
            404,
        );

        return Storage::disk('local')->response(
            $user->profile_picture_path,
            null,
            [
                'Cache-Control' => 'private, max-age=300',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }
}
