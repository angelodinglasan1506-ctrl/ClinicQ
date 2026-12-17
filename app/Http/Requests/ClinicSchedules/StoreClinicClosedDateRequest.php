<?php

namespace App\Http\Requests\ClinicSchedules;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicClosedDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageClinicSettings) ?? false;
    }

    public function rules(): array
    {
        return [
            'closed_on' => ['required', 'date', 'after_or_equal:today', Rule::unique('clinic_closed_dates', 'closed_on')],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
