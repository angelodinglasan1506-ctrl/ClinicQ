<?php

namespace App\Http\Requests\Auth;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageOwnProfile) ?? false;
    }

    public function rules(): array
    {
        $profileId = $this->user()?->patientProfile?->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
            'student_employee_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('patient_profiles', 'student_employee_id')->ignore($profileId),
            ],
            'contact_number' => ['required', 'string', 'regex:/\A[0-9]{11}\z/'],
            'department' => ['nullable', 'string', 'max:120'],
            'year_level' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_number.regex' => 'Contact number must be exactly 11 digits (0-9).',
        ];
    }
}
