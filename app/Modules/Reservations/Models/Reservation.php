<?php

namespace App\Modules\Reservations\Models;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Enums\ReservationStatus;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Issue #8: one reservation of some portions of a listing.
// Nothing is fillable from forms: only the actions set these columns.
class Reservation extends Model
{
    // HasFactory lets my tests make pretend reservations quickly.
    use HasFactory;

    // Tell Laravel to turn the saved status into the ReservationStatus enum.
    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
        ];
    }

    // My factory is in database/factories, so I tell Laravel where to find it.
    protected static function newFactory(): ReservationFactory
    {
        return ReservationFactory::new();
    }

    // The listing that was reserved.
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    // The person who reserved it.
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Did this person make the reservation? Yes or no.
    public function isRecipient(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    // Did this person post the listing that was reserved? Yes or no.
    public function isDonor(User $user): bool
    {
        return $this->listing->isOwnedBy($user);
    }
}
