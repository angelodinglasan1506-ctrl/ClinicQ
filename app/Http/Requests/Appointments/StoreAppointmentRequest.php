<?php

namespace App\Http\Requests\Appointments;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Appointment::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'appointment_slot_id' => ['required', 'integer', Rule::exists('appointment_slots', 'id')->where('is_active', true)],
            'reason' => ['required', Rule::in([
                'General Consultation',
                'Headache',
                'Fever',
                'Cough and Colds',
                'Stomach Pain',
                'Injury or Wound',
                'Medical Certificate Request',
                'Follow-up Consultation',
                'Other Concerns',
            ])],
            'reason_details' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
