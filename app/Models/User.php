<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Accounts\Models\AllergyProfile;
use App\Modules\Accounts\Models\BusinessProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// "role" is not fillable on purpose, so a user can never set it through a form.
// It is only set in code (registration, the admin role page and the create-admin command).
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'age_confirmed_at' => 'datetime',
        ];
    }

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

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isFoodBusiness(): bool
    {
        return $this->role === Role::FoodBusiness;
    }

    /**
     * True if this user has declared a food business registration number.
     */
    public function hasFoodBusinessRegistration(): bool
    {
        return filled($this->businessProfile?->food_business_registration_number);
    }

    /**
     * Whether this user may post listings. Individuals can (they confirm the food is
     * sealed or whole raw produce on each listing). Food businesses need a declared
     * registration number first. Moderators and admins don't post listings.
     */
    public function canPostListings(): bool
    {
        return match ($this->role) {
            Role::Individual => true,
            Role::FoodBusiness => $this->hasFoodBusinessRegistration(),
            default => false,
        };
    }
}
