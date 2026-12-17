<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterPatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'student_employee_id' => ['required', 'string', 'max:80', Rule::unique('patient_profiles', 'student_employee_id')],
            'contact_number' => ['required', 'string', 'regex:/\A[0-9]{11}\z/'],
            'department' => ['nullable', 'string', 'max:120'],
            'year_level' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(6)->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_number.regex' => 'Contact number must be exactly 11 digits (0-9).',
            'password.min' => 'Password must be at least 6 characters.',
            'password.numbers' => 'Password must include at least one number.',
        ];
    }
}
