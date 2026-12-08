<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\HasUserProfileRules;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    use HasUserProfileRules {
        messages as profilePictureMessages;
    }

    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->userProfileRules() + [
            'username' => ['required', 'string', 'alpha_dash:ascii', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where(fn ($query) => $query->whereIn('name', ['admin', 'dispatcher', 'volunteer'])),
            ],
            'barangay' => ['required_if:role_id,'.$this->volunteerRoleId(), 'nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'documents' => [
                'nullable',
                'array:endorsement_letter,barangay_clearance,certificate_of_residency',
                Rule::prohibitedIf((int) $this->input('role_id') !== $this->volunteerRoleId()),
            ],
            'documents.*' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->profilePictureMessages() + [
            'documents.*.max' => 'Each document must not be larger than 5 MB.',
            'documents.*.mimes' => 'Each document must be a PDF, JPG, or PNG file.',
        ];
    }

    /**
     * Split a full "name" into first_name and last_name for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('first_name') && $this->has('name')) {
            $nameParts = explode(' ', trim((string) $this->input('name')), 2);
            $this->merge([
                'first_name' => $nameParts[0] ?? '',
                'last_name' => $nameParts[1] ?? null,
            ]);
        }
    }

    private function volunteerRoleId(): int
    {
        return (int) Role::query()->where('name', 'volunteer')->value('id');
    }
}
