<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreClinicUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        $isSystemManager = $this->user()?->hasPermission(Permission::ManageSystemAccounts) ?? false;
        $allowedRoles = $isSystemManager
            ? UserRole::cases()
            : [UserRole::Patient, UserRole::Nurse, UserRole::Doctor];
        $role = UserRole::tryFrom((string) $this->input('role'));
        $isPatient = $role === UserRole::Patient;
        $isClinicStaff = in_array($role, [
            UserRole::Nurse,
            UserRole::Doctor,
        ], true);

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_map(
                static fn (UserRole $role): string => $role->value,
                $allowedRoles,
            ))],
            'password' => ['required', 'confirmed', Password::min(6)->numbers()],
            'student_employee_id' => [
                Rule::requiredIf($isPatient),
                Rule::prohibitedIf(! $isPatient),
                'string',
                'max:50',
                'unique:patient_profiles,student_employee_id',
            ],
            'contact_number' => [
                Rule::requiredIf($isPatient),
                Rule::prohibitedIf(! $isPatient),
                'string',
                'regex:/\A[0-9]{11}\z/',
            ],
            'department' => ['nullable', 'string', 'max:120'],
            'year_level' => ['nullable', Rule::prohibitedIf(! $isPatient), 'string', 'max:80'],
            'employee_id' => [
                Rule::requiredIf($isClinicStaff),
                Rule::prohibitedIf(! $isClinicStaff),
                'string',
                'max:50',
                'unique:staff_profiles,employee_id',
            ],
            'position' => ['nullable', Rule::prohibitedIf(! $isClinicStaff), 'string', 'max:120'],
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
