<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Anyone who isn't logged in can register (the "guest" middleware handles that).
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
            // Only individual or food business. Moderator and admin are refused here.
            'role' => ['required', Rule::in(array_map(fn (Role $role) => $role->value, Role::selfRegisterable()))],
            'age_confirmed' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Choose individual or food business.',
            'age_confirmed.accepted' => 'You must confirm you are 18 or over to register.',
        ];
    }
}
