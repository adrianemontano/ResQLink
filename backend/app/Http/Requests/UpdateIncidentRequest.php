<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimitsIncidentMedia;
use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

class UpdateIncidentRequest extends FormRequest
{
    use LimitsIncidentMedia;

    /** Count the report's saved attachments toward the per-report limits. */
    protected function existingIncidentMedia(): Collection
    {
        $incident = $this->route('incident');

        return $incident instanceof Incident ? $incident->photos()->get(['id', 'media_type', 'size']) : collect();
    }

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->is_active) {
            return false;
        }

        return $user->hasRole('volunteer')
            && $user->volunteerProfile?->verification_status === 'verified';
    }

    public function rules(): array
    {
        return [
            'barangay' => ['sometimes', 'string', 'max:100'],
            'nearest_landmark' => ['sometimes', 'string', 'max:255'],
            'affected_population' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'impact_radius' => ['sometimes', 'numeric', 'gt:0', 'max:100000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000', function ($attribute, $value, $fail) {
                $words = str_word_count(strip_tags((string) $value));
                if ($words > 300) {
                    $fail('The notes field must not exceed 300 words.');
                }
            }],
            // The camera photo or video can be added only when the report has
            // none, so the evidence dispatchers already reviewed is never replaced.
            'photo' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,video/mp4,video/webm,video/quicktime', 'max:25600', function ($attribute, $value, $fail) {
                if ($this->route('incident')?->photos()->exists()) {
                    $fail('This incident already has a photo.');
                }
            }],
            // Additional photos or videos are always added alongside existing ones.
            'media' => ['nullable', 'array', 'max:5'],
            'media.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime',
                'max:25600',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.mimetypes' => 'The photo must be JPEG or PNG, or the video MP4, MOV, or WEBM.',
            'photo.max' => 'The photo must not exceed 25 MB, and a video must not exceed 15 MB.',
            'photo.uploaded' => 'The photo or video could not be uploaded, usually because it is too large. Please take it again.',
        ];
    }
}
