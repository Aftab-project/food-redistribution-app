<?php

namespace App\Modules\Accounts\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A food business user's business name and declared food business registration number.
 */
// These are the only two fields that can be filled in from a form.
#[Fillable(['business_name', 'food_business_registration_number'])]
class BusinessProfile extends Model
{
    // Each business profile belongs to one person's account.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
