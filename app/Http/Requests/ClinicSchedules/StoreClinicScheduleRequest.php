<?php

namespace App\Http\Requests\ClinicSchedules;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class StoreClinicScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageClinicSettings) ?? false;
    }

    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
            'slot_duration_minutes' => ['required', 'integer', 'between:10,240'],
            'capacity' => ['required', 'integer', 'between:1,500'],
        ];
    }
}
