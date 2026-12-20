<?php

namespace App\Modules\Accounts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// This file checks the "delete account" form before anything is deleted.
class DeleteAccountRequest extends FormRequest
{
    // The delete form shows its errors from this bag.
    protected $errorBag = 'userDeletion';

    // Is this person allowed to delete this account?
    // The answer comes from UserPolicy (only your own).
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->user());
    }

    // The rules the form has to follow.
    public function rules(): array
    {
        return [
            // They must type their current password, so nobody can delete
            // their account just by using a computer they left logged in.
            'password' => ['required', 'current_password'],
        ];
    }
}
