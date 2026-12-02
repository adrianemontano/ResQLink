<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true
            && $this->user()->hasRole('volunteer')
            && $this->user()->volunteerProfile?->verification_status === 'verified';
    }

    public function rules(): array
    {
        return [
            'barangay' => ['sometimes', 'string', 'max:100'],
            'nearest_landmark' => ['sometimes', 'string', 'max:255'],
            'affected_population' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'impact_radius' => ['sometimes', 'numeric', 'gt:0', 'max:100000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000', function ($attribute, $value, $fail) {
                $words = str_word_count(strip_tags($value));
                if ($words > 300) {
                    $fail('The situation field must not exceed 300 words.');
                }
            }],
            // Volunteers may add a photo only when the report has none, so the
            // evidence dispatchers already reviewed is never replaced.
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120', function ($attribute, $value, $fail) {
                if ($this->route('incident')?->photos()->exists()) {
                    $fail('This incident already has a photo.');
                }
            }],
        ];
    }

    public function attributes(): array
    {
        // The form labels the `notes` field "Situation".
        return ['notes' => 'situation'];
    }

    public function messages(): array
    {
        return [
            'photo.image' => 'Photo must be an image.',
            'photo.mimes' => 'Photo must be JPEG, JPG, or PNG.',
            'photo.max' => 'Photo must not exceed 5 MB.',
        ];
    }
}