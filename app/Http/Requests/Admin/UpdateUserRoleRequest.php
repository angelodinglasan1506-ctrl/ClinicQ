<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            && ($this->user()?->can('assignRole', $target) ?? false);
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(\App\Enums\UserRole::class)],
        ];
    }
}
