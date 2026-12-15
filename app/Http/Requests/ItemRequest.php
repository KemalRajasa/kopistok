<?php

namespace App\Http\Requests;

use App\Models\Item;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Used for both store and update. Role check lives on the route (role:admin).
// No `stock` rule on purpose: stock only changes through stock in/out.
class ItemRequest extends FormRequest
{
    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('items')->ignore($item)],
            'name' => ['required', 'string', 'max:255'],
            'unit' => [
                'required', Rule::in(Item::UNITS),
                // Existing stock is counted in the old unit; switching would silently change its meaning.
                function (string $attribute, mixed $value, Closure $fail) use ($item) {
                    if ($item && $value !== $item->unit && $item->hasMovements()) {
                        $fail("The unit can't change once this item has stock history (it is counted in {$item->unit}).");
                    }
                },
            ],
            'min_stock' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }
}
