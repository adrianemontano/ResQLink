<?php

namespace App\Http\Requests;

class StoreAdminIncidentRequest extends StoreIncidentRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && $user->hasRole('admin');
    }
}
