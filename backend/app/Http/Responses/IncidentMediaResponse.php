<?php

namespace App\Http\Responses;

use App\Models\IncidentPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Sends a private incident photo or video for inline viewing.
 *
 * A file response answers HTTP Range requests with 206 Partial Content, so
 * browsers load only the part of a video they need (metadata first, then the
 * part being watched) and can seek. Safari on iPhone and iPad will not play
 * video from a server without Range support. The private cache lets the same
 * browser reuse the file instead of downloading it again on every view.
 */
class IncidentMediaResponse
{
    public static function inline(IncidentPhoto $media): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($media->file_path);

        $response = response()->file($path, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
        ]);
        // Incident media is sensitive: only the signed-in user's browser may
        // cache it, never a shared proxy. Set after creation because the file
        // response otherwise marks itself public.
        $response->setPrivate();
        $response->setMaxAge(3600);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            self::asciiName($media->original_name ?: basename($media->file_path)),
        );

        return $response;
    }

    /** Content-Disposition needs an ASCII fallback name. */
    private static function asciiName(string $name): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]|["\\\\\/%]/', '_', $name);

        return $ascii !== '' ? $ascii : 'incident-media';
    }
}
