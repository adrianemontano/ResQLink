<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasUserProfileRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    use HasUserProfileRules;

    public function authorize(): bool
    {
        return $this->user()?->canAccessWeb() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();

        return $this->userProfileRules() + [
            'username' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
        ];
    }
}
