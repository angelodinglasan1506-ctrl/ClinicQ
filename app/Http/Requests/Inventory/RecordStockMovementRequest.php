<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageInventory) ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['stock_in', 'stock_out'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
