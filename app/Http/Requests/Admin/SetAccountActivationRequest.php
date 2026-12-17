<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SetAccountActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            && ($this->user()?->can('setActive', $target) ?? false);
    }

    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
