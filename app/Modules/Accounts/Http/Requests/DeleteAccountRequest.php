<?php

namespace App\Modules\Accounts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
    // The delete form shows its errors from this bag.
    protected $errorBag = 'userDeletion';

    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->user());
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'current_password'],
        ];
    }
}
