<?php

namespace App\Http\Requests\AppointmentSlots;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageClinicSchedules) ?? false;
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }
}
