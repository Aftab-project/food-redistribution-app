<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// This file checks the sign-up form before an account is made.
class RegisterRequest extends FormRequest
{
    /**
     * Anyone who isn't logged in can register (the "guest" middleware handles that).
     */
    public function authorize(): bool
    {
        return true;
    }

    // The rules the form has to follow.
    public function rules(): array
    {
        return [
            // A name is needed, and it can't be too long.
            'name' => ['required', 'string', 'max:255'],

            // A real email address, in lower case, that nobody else has used.
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],

            // A strong enough password, typed twice the same.
            'password' => ['required', 'confirmed', Password::defaults()],
            // Only individual or food business. Moderator and admin are refused here.
            'role' => ['required', Rule::in(array_map(fn (Role $role) => $role->value, Role::selfRegisterable()))],

            // They must tick the "I am 18 or over" box.
            'age_confirmed' => ['accepted'],
        ];
    }

    // Clearer error messages than the standard ones, in plain English.
    public function messages(): array
    {
        return [
            'role.in' => 'Choose individual or food business.',
            'age_confirmed.accepted' => 'You must confirm you are 18 or over to register.',
        ];
    }
}
