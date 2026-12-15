<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Used for both store and update. Role check lives on the route (role:admin).
class SupplierRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Phone may only contain digits, spaces, +, - and brackets.'];
    }
}
