<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Accounts\Models\AllergyProfile;
use App\Modules\Accounts\Models\BusinessProfile;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Models\Block;
use App\Modules\Moderation\Models\Report;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Reservations\Models\Reservation;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// "role" is not fillable on purpose, so a user can never set it through a form.
// It is only set in code (registration, the admin role page and the create-admin command).
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
// This file describes a user account: what's saved about them and what they're allowed to do.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    // HasFactory lets my tests make pretend users quickly.
    // Notifiable lets the app send them in-app notifications later on.
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // Tell Laravel how to treat some of the saved values.
        return [
            // These are dates and times.
            'email_verified_at' => 'datetime',
            // The password is always scrambled (hashed) before it's saved, so I never store the real one.
            'password' => 'hashed',
            // The role is turned into one of the four roles in Role.php.
            'role' => Role::class,
            'age_confirmed_at' => 'datetime',
            // Issue #12: when a moderator suspended them (empty if they're not suspended).
            'suspended_at' => 'datetime',
        ];
    }

    // Each food business has one business profile with its name and registration number.
    public function businessProfile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }

    // Each user can have one allergy profile, but only if they've agreed to it.
    // Most users won't have one, and the app works fine without it.
    public function allergyProfile(): HasOne
    {
        return $this->hasOne(AllergyProfile::class);
    }

    // Issue #7: the allergens in this person's allergy profile, but only if they agreed to it.
    // No profile, or no consent, gives an empty list. Search uses this to hide unsafe food.
    public function consentedAllergens(): array
    {
        $profile = $this->allergyProfile;

        if (! $profile || ! $profile->consented_at) {
            return [];
        }

        return $profile->allergens;
    }

    // Issue #6: the food listings this person has posted.
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    // Issue #8: the reservations this person has made (as a recipient).
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    // Issue #11: the requests this person has posted on the board.
    public function foodRequests(): HasMany
    {
        return $this->hasMany(FoodRequest::class);
    }

    // Issue #12: the reports this person has made.
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    // Issue #12: the people this person has blocked.
    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class, 'blocker_id');
    }

    // Issue #12: is this person a moderator or an admin? They can use the moderation queue.
    public function isStaff(): bool
    {
        return in_array($this->role, [Role::Moderator, Role::Admin], true);
    }

    // Issue #12: has a moderator suspended this person? Yes or no.
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    // Issue #12: a query for the ids of everyone who is suspended. Search, the Requests board
    // and request matching use it to hide their listings and requests until it's lifted.
    public static function suspendedIds(): Builder
    {
        return self::query()->whereNotNull('suspended_at')->select('id');
    }

    // Is this person an admin? Yes or no.
    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    // Is this person a food business? Yes or no.
    public function isFoodBusiness(): bool
    {
        return $this->role === Role::FoodBusiness;
    }

    /**
     * True if this user has declared a food business registration number.
     */
    public function hasFoodBusinessRegistration(): bool
    {
        // Yes if they have a business profile and the number box isn't empty.
        return filled($this->businessProfile?->food_business_registration_number);
    }

    /**
     * Whether this user may post listings. Individuals can (they confirm the food is
     * sealed or whole raw produce on each listing). Food businesses need a declared
     * registration number first. Moderators and admins don't post listings.
     */
    public function canPostListings(): bool
    {
        // Pick the answer based on their role.
        return match ($this->role) {
            // Individuals can always post.
            Role::Individual => true,
            // Food businesses can post only once they've added their registration number.
            Role::FoodBusiness => $this->hasFoodBusinessRegistration(),
            // Anyone else (moderators and admins) can't post.
            default => false,
        };
    }
}
