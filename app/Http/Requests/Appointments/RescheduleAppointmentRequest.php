<?php

namespace App\Http\Requests\Appointments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cancel', $this->route('appointment')) ?? false;
    }

    public function rules(): array
    {
        return [
            'appointment_slot_id' => [
                'required',
                'integer',
                Rule::exists('appointment_slots', 'id')->where('is_active', true),
            ],
        ];
    }
}
