<?php

namespace App\Http\Requests\Queue;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class StoreWalkInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::RegisterWalkIns) ?? false;
    }

    public function rules(): array
    {
        return [
            'patient_profile_id' => ['required', 'integer', 'exists:patient_profiles,id'],
        ];
    }
}
