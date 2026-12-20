<?php

namespace App\Modules\Accounts\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// This file describes one person's allergy profile.
// Each one is a row in the allergy_profiles table.
//
// Allergy information is health data, so it must stay inside the app.
// It must never be sent to Chatbase or any other outside service.
class AllergyProfile extends Model
{
    // The two things that can be saved: the allergens and when they agreed.
    protected $fillable = ['allergens', 'consented_at'];

    // Tells the app how to read these two columns.
    protected function casts(): array
    {
        return [
            // The allergens are saved as a list, so read them back as a list.
            'allergens' => 'array',

            // The consent time is read back as a proper date and time.
            'consented_at' => 'datetime',
        ];
    }

    // Every allergy profile belongs to one user.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
