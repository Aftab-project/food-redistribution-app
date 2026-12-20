<?php

namespace App\Modules\Accounts\Enums;

/**
 * The four user roles. The value is what is saved in users.role.
 */
enum Role: string
{
    case Individual = 'individual';
    case FoodBusiness = 'food_business';
    case Moderator = 'moderator';
    case Admin = 'admin';

    /**
     * The roles a new user can pick when registering.
     * Moderator and admin can only be given by an admin.
     *
     * @return array<int, Role>
     */
    public static function selfRegisterable(): array
    {
        return [self::Individual, self::FoodBusiness];
    }

    /**
     * The name shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individual',
            self::FoodBusiness => 'Food business',
            self::Moderator => 'Moderator',
            self::Admin => 'Admin',
        };
    }
}
