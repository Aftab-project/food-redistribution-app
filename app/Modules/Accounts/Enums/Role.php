<?php

namespace App\Modules\Accounts\Enums;

/**
 * The four user roles. The value is what is saved in users.role.
 */
enum Role: string
{
    // Someone giving away or collecting food for themselves.
    case Individual = 'individual';

    // A small food business, like a café or bakery.
    case FoodBusiness = 'food_business';

    // Someone who checks reports and keeps the app safe.
    case Moderator = 'moderator';

    // Someone who runs the app and can give people roles.
    case Admin = 'admin';

    /**
     * The roles a new user can pick when registering.
     * Moderator and admin can only be given by an admin.
     *
     * @return array<int, Role>
     */
    public static function selfRegisterable(): array
    {
        // Only these two show on the sign-up form.
        return [self::Individual, self::FoodBusiness];
    }

    /**
     * The name shown to users.
     */
    public function label(): string
    {
        // Turn each role into a friendly name for the screen.
        return match ($this) {
            self::Individual => 'Individual',
            self::FoodBusiness => 'Food business',
            self::Moderator => 'Moderator',
            self::Admin => 'Admin',
        };
    }
}
