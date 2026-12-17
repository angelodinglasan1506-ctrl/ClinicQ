<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageSystemSettings) ?? false;
    }

    public function rules(): array
    {
        return [
            'registration_enabled' => ['required', 'boolean'],
            'appointment_booking_enabled' => ['required', 'boolean'],
        ];
    }
}
