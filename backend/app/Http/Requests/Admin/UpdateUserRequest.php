<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\HasUserProfileRules;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    use HasUserProfileRules;

    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $managedUser = $this->route('user');

        return $this->userProfileRules() + [
            'username' => [
                'required',
                'string',
                'alpha_dash:ascii',
                'max:255',
                Rule::unique('users', 'username')->ignore($managedUser),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($managedUser),
            ],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where(fn ($query) => $query->whereIn('name', ['admin', 'dispatcher', 'volunteer'])),
            ],
            'barangay' => ['required_if:role_id,'.$this->volunteerRoleId(), 'nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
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
