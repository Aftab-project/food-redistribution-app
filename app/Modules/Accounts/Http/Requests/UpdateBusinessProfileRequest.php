<?php

namespace App\Modules\Accounts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// This file checks the food business details form before anything is saved.
class UpdateBusinessProfileRequest extends FormRequest
{
    // Is this person allowed to edit business details?
    // The answer comes from UserPolicy (only their own, and only if they're a food business).
    public function authorize(): bool
    {
        return $this->user()->can('updateBusinessProfile', $this->user());
    }

    // The rules the form has to follow.
    public function rules(): array
    {
        return [
            // The business name is needed.
            'business_name' => ['required', 'string', 'max:255'],

            // The registration number can be left blank for now, but can't be too long.
            'food_business_registration_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}
