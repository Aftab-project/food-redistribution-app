<?php

namespace App\Modules\Moderation\Models;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use App\Modules\Moderation\Enums\ReportReason;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

// Issue #12: one person's report about a listing, a listing photo or a request.
// user_id, the item and status are left out of Fillable on purpose: only my code sets those.
#[Fillable(['reason', 'note'])]
class Report extends Model
{
    // The short names saved in reports.reportable_type for each kind of item.
    // They're registered with Laravel in AppServiceProvider, so the database holds
    // "listing" rather than the full class name.
    public const TYPES = [
        'listing' => Listing::class,
        'listing_photo' => ListingPhoto::class,
        'food_request' => FoodRequest::class,
    ];

    // Tell Laravel how to treat some of the saved values.
    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    // The person who made the report.
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // The item that was reported. This is empty if the item has since been deleted.
    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    // Is it still waiting in the queue? Yes or no.
    public function isOpen(): bool
    {
        return $this->status === ReportStatus::Open;
    }

    // The open reports about the same item as this one (including this one).
    public function openReportsForSameItem()
    {
        return self::query()
            ->where('reportable_type', $this->reportable_type)
            ->where('reportable_id', $this->reportable_id)
            ->where('status', ReportStatus::Open->value);
    }

    // The person who posted the reported item, or nobody if the item has been deleted.
    public function itemOwner(): ?User
    {
        return self::ownerOf($this->reportable);
    }

    // The person who posted an item: the donor of a listing (or a listing's photo),
    // or the person who asked for a request.
    public static function ownerOf(?Model $item): ?User
    {
        return match (true) {
            $item instanceof Listing => $item->donor,
            $item instanceof ListingPhoto => $item->listing->donor,
            $item instanceof FoodRequest => $item->requester,
            default => null,
        };
    }

    // The words for the kind of item, e.g. "listing", for the screen.
    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'listing' => 'listing',
            'listing_photo' => 'photo',
            'food_request' => 'request',
            default => 'item',
        };
    }

    // A short description of an item for the screen and the audit log, e.g. the listing's title.
    public static function describe(Model $item): string
    {
        return match (true) {
            $item instanceof Listing => $item->title,
            $item instanceof ListingPhoto => 'Photo on "'.$item->listing->title.'"',
            $item instanceof FoodRequest => $item->title,
            default => '',
        };
    }
}
