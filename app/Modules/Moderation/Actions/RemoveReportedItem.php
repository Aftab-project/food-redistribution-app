<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Listings\Actions\WithdrawListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\Report;
use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Issue #12: a moderator removes a reported item:
//   - a listing is withdrawn, using the same WithdrawListing as the donor's own button,
//     so its open reservations are cancelled (and the recipients told) in the usual way
//   - a request is closed, so it leaves the board and gets no more matches
//   - a photo is deleted, file and all
// Every open report about the item is then marked as actioned.
class RemoveReportedItem
{
    public function __construct(private WithdrawListing $withdraw, private RecordAudit $audit) {}

    public function handle(Report $report, User $moderator): void
    {
        $item = $report->reportable;
        $owner = $report->itemOwner();

        // Note these before a photo is deleted, so the audit entry can still say what it was.
        $description = Report::describe($item);
        $photoPath = $item instanceof ListingPhoto ? $item->path : null;

        DB::transaction(function () use ($report, $moderator, $item, $owner, $description) {
            // Do the right thing for each kind of item, and note which action it was.
            $action = match (true) {
                $item instanceof Listing => $this->withdrawListing($item),
                $item instanceof FoodRequest => $this->closeRequest($item),
                $item instanceof ListingPhoto => $this->deletePhoto($item),
            };

            // Mark every open report about the item as dealt with.
            $count = $report->openReportsForSameItem()->update([
                'status' => ReportStatus::Actioned->value,
                'resolved_by' => $moderator->id,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit->handle($moderator, $action, $item, $owner, [
                'item_type' => $report->reportable_type,
                'item_id' => $report->reportable_id,
                'item' => $description,
                'reports' => $count,
            ]);
        });

        // Delete the photo file only once the database changes are saved.
        if ($photoPath !== null) {
            Storage::disk('local')->delete($photoPath);
        }
    }

    // Withdraw the listing, which also cancels its Pending and Confirmed reservations.
    private function withdrawListing(Listing $listing): AuditAction
    {
        $this->withdraw->handle($listing);

        return AuditAction::ListingWithdrawn;
    }

    // Close the request.
    private function closeRequest(FoodRequest $foodRequest): AuditAction
    {
        $foodRequest->status = FoodRequestStatus::Closed;
        $foodRequest->save();

        return AuditAction::RequestClosed;
    }

    // Delete the photo's row. The file is deleted after the transaction (see handle).
    private function deletePhoto(ListingPhoto $photo): AuditAction
    {
        $photo->delete();

        return AuditAction::PhotoDeleted;
    }
}
