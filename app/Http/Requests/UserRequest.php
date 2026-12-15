<?php

namespace App\Http\Requests;

use App\Models\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// Used for both store and update. Role check lives on the route (role:admin).
class UserRequest extends FormRequest
{
    public function rules(): array
    {
        $target = $this->route('user');
        // The acting admin can't lock themselves out; that also guarantees one active admin always remains.
        $isSelf = $target && $target->is($this->user());

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($target)],
            'role_id' => [
                'required', 'integer', 'exists:roles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($isSelf) {
                    if ($isSelf && Role::whereKey($value)->value('name') !== Role::ADMIN) {
                        $fail("You can't remove the admin role from your own account.");
                    }
                },
            ],
            'is_active' => [
                'required', 'boolean',
                function (string $attribute, mixed $value, Closure $fail) use ($isSelf) {
                    if ($isSelf && ! $this->boolean('is_active')) {
                        $fail("You can't deactivate your own account.");
                    }
                },
            ],
            'password' => [$target ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }
}
