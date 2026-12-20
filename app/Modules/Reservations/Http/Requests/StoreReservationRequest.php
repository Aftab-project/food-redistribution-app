<?php

namespace App\Modules\Reservations\Http\Requests;

use App\Modules\Reservations\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

// Issue #8: checks the "Reserve" form on a listing's page.
class StoreReservationRequest extends FormRequest
{
    // Only if ReservationPolicy::create says this person can reserve this listing.
    public function authorize(): bool
    {
        return $this->user()->can('create', [Reservation::class, $this->route('listing')]);
    }

    // At least 1 portion, and no more than are left right now.
    // (The claim checks again in the database, in case someone else reserves first.)
    public function rules(): array
    {
        return [
            'portions' => ['required', 'integer', 'min:1', 'max:'.$this->route('listing')->portions],
        ];
    }

    // Plainer messages for the portions box.
    public function messages(): array
    {
        return [
            'portions.max' => 'There are only :max portions left.',
        ];
    }
}
