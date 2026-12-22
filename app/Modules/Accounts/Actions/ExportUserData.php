<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;

// This file collects everything I hold about one person, so they can download it.
// This is part of their data rights under UK GDPR.
class ExportUserData
{
    /**
     * Everything we hold about this one user, ready to save as JSON.
     * When later modules add personal data (listings, reservations, allergy profile), add it here.
     */
    // $user is the person asking for their data.
    public function handle(User $user): array
    {
        // Get their business profile (this is empty if they're not a food business).
        $profile = $user->businessProfile;

        // Get their allergy profile (this is empty if they never gave consent).
        $allergies = $user->allergyProfile;

        // Put it all together in one list.
        return [
            // When the download was made.
            'exported_at' => now()->toIso8601String(),

            // Their basic account details.
            // I leave out the password on purpose, because it should never leave the database.
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'age_confirmed_at' => $user->age_confirmed_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ],

            // Their business details, if they have any.
            // If they don't, this is just empty (null).
            'business_profile' => $profile ? [
                'business_name' => $profile->business_name,
                'food_business_registration_number' => $profile->food_business_registration_number,
                'created_at' => $profile->created_at?->toIso8601String(),
                'updated_at' => $profile->updated_at?->toIso8601String(),
            ] : null,

            // Issue #5: their allergy profile and the date they gave consent.
            // If they haven't saved one (or withdrew consent), this is just empty (null).
            'allergy_profile' => $allergies ? [
                'allergens' => $allergies->allergens,
                'consented_at' => $allergies->consented_at->toIso8601String(),
            ] : null,

            // Issue #6: every listing they've posted, including the private pickup address,
            // because it's their own data.
            'listings' => $user->listings()->with('photos')->oldest()->get()->map(fn ($listing) => [
                'id' => $listing->id,
                'title' => $listing->title,
                'description' => $listing->description,
                'portions' => $listing->portions,
                'date_type' => $listing->date_type->value,
                'food_date' => $listing->food_date->toDateString(),
                'allergen_status' => $listing->allergen_status->value,
                'allergens' => $listing->allergens,
                'dietary_tags' => $listing->dietary_tags,
                'pickup_starts_at' => $listing->pickup_starts_at->toIso8601String(),
                'pickup_ends_at' => $listing->pickup_ends_at->toIso8601String(),
                'postcode' => $listing->postcode,
                'pickup_address' => $listing->pickup_address,
                'sealed_declared_at' => $listing->sealed_declared_at?->toIso8601String(),
                'status' => $listing->status->value,
                'created_at' => $listing->created_at?->toIso8601String(),
                // Issue #21: a link to each photo, which they can open while logged in.
                'photos' => $listing->photos->map(fn ($photo) => [
                    'url' => route('listings.photos.show', [$listing, $photo]),
                    'alt_text' => $photo->alt_text,
                    'added_at' => $photo->created_at?->toIso8601String(),
                ])->all(),
            ])->all(),

            // Issue #11: their requests on the board, with the full postcode, because it's their own data.
            'food_requests' => $user->foodRequests()->oldest()->oldest('id')->get()->map(fn ($request) => [
                'id' => $request->id,
                'title' => $request->title,
                'dietary_tags' => $request->dietary_tags,
                'postcode' => $request->postcode,
                'radius_km' => $request->radius_km,
                'ends_on' => $request->ends_on->toDateString(),
                'status' => $request->status->value,
                'created_at' => $request->created_at?->toIso8601String(),
            ])->all(),

            // Issue #12: the reports they've made: what kind of item, its number, the reason,
            // their note and where it's up to.
            'reports' => $user->reports()->oldest()->oldest('id')->get()->map(fn ($report) => [
                'item_type' => $report->reportable_type,
                'item_id' => $report->reportable_id,
                'reason' => $report->reason->value,
                'note' => $report->note,
                'status' => $report->status->value,
                'created_at' => $report->created_at?->toIso8601String(),
            ])->all(),

            // Issue #12: the people they've blocked, by where they blocked them from.
            // The other person's name and id are left out, because that's their data, not this user's.
            'blocks' => $user->blocks()->oldest()->oldest('id')->get()->map(fn ($block) => [
                'blocked_from' => $block->blocked_from,
                'created_at' => $block->created_at?->toIso8601String(),
            ])->all(),

            // Issue #10: their in-app notifications, oldest first.
            'notifications' => $user->notifications()->reorder()->oldest()->get()->map(fn ($notification) => [
                'message' => $notification->data['message'] ?? null,
                'link' => $notification->data['url'] ?? null,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
