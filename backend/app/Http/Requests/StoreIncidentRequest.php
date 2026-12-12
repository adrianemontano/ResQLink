<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimitsIncidentMedia;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentRequest extends FormRequest
{
    use LimitsIncidentMedia;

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
            'category' => ['required', 'string', 'in:Flood,Earthquake,Landslide,Fire'],
            'barangay' => ['required', 'string', 'max:100'],
            'nearest_landmark' => ['required', 'string', 'max:255'],
            'affected_population' => ['required', 'integer', 'min:0', 'max:1000000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'impact_radius' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            // "Take photo or video": a JPEG/PNG photo (resized in the browser) or a video.
            'photo' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,video/mp4,video/webm,video/quicktime', 'max:25600'],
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
            'category.required' => 'Please select category.',
            'category.in' => 'Please select a valid category.',
            'barangay.required' => 'Please enter barangay.',
            'nearest_landmark.required' => 'Please enter nearest landmark.',
            'affected_population.required' => 'Please enter affected persons.',
            'affected_population.integer' => 'Affected persons must be a number.',
            'affected_population.min' => 'Affected persons cannot be negative.',
            'latitude.required' => 'Please enter latitude.',
            'latitude.numeric' => 'Latitude must be a number.',
            'latitude.between' => 'Latitude must be between -90 and 90.',
            'longitude.required' => 'Please enter longitude.',
            'longitude.numeric' => 'Longitude must be a number.',
            'longitude.between' => 'Longitude must be between -180 and 180.',
            'impact_radius.required' => 'Please enter impact radius.',
            'impact_radius.numeric' => 'Impact radius must be a number.',
            'impact_radius.gt' => 'Impact radius must be greater than zero.',
            'photo.mimetypes' => 'The photo must be JPEG or PNG, or the video MP4, MOV, or WEBM.',
            'photo.max' => 'The photo must not exceed 25 MB, and a video must not exceed 15 MB.',
            'photo.uploaded' => 'The photo or video could not be uploaded, usually because it is too large. Please take it again.',
        ];
    }
}
