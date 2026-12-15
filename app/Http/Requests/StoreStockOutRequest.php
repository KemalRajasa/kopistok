<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Role check lives on the route (role:admin,staff). Stock sufficiency is checked atomically in StockService.
class StoreStockOutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'qty' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
