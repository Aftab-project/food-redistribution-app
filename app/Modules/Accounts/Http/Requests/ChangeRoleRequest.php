<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Modules\Accounts\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// This file checks the "change role" form before anything is saved.
class ChangeRoleRequest extends FormRequest
{
    // Is this person allowed to change this user's role?
    // The answer comes from the rules in UserPolicy (admins only, and not their own).
    public function authorize(): bool
    {
        return $this->user()->can('changeRole', $this->route('user'));
    }

    // The rules the form has to follow.
    public function rules(): array
    {
        return [
            // A role must be picked, and it must be one of the four real roles.
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }
}
