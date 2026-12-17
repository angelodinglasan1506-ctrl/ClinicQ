<?php

namespace App\Http\Requests\Inventory;

use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inventoryItem = $this->route('inventoryItem');

        return $inventoryItem instanceof InventoryItem
            && ($this->user()?->can('update', $inventoryItem) ?? false);
    }

    public function rules(): array
    {
        $inventoryItem = $this->route('inventoryItem');

        return [
            'sku' => ['required', 'string', 'max:80', Rule::unique('inventory_items', 'sku')->ignore($inventoryItem instanceof InventoryItem ? $inventoryItem : null)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:40'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'expires_on' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
        ];
    }
}
