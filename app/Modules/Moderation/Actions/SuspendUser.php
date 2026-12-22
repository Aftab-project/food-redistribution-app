<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\Report;
use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\DB;

// Issue #12: a moderator suspends the person who posted a reported item.
// A suspended person can't log in, and if they're already logged in they're logged out
// on their next click (see EnsureUserIsNotSuspended), so they can't post, reserve or report.
// While they're suspended, their listings and requests are hidden from everyone else
// (see User::suspendedIds), and the Pending and Confirmed reservations on their food are cancelled.
class SuspendUser
{
    public function __construct(private RecordAudit $audit, private ChangeReservationStatus $changeStatus) {}

    public function handle(Report $report, User $moderator): void
    {
        $owner = $report->itemOwner();
        $item = $report->reportable;

        DB::transaction(function () use ($report, $moderator, $owner, $item) {
            // Mark them as suspended from now.
            $owner->suspended_at = now();
            $owner->save();

            // Throw away their saved logins, so they're logged out on every device.
            DB::table('sessions')->where('user_id', $owner->id)->delete();

            // Cancel the Pending and Confirmed reservations on their food, through the usual
            // state rules, so the recipients are told and nobody turns up for hidden food.
            $open = Reservation::query()
                ->whereHas('listing', fn ($query) => $query->where('user_id', $owner->id))
                ->whereIn('status', [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value])
                ->get();

            foreach ($open as $reservation) {
                try {
                    $this->changeStatus->handle($reservation, ReservationStatus::Cancelled);
                } catch (InvalidStatusChange) {
                    // It was changed at the same moment (e.g. the recipient cancelled it), so there's nothing to do.
                }
            }

            // Mark every open report about the item as dealt with.
            $count = $report->openReportsForSameItem()->update([
                'status' => ReportStatus::Actioned->value,
                'resolved_by' => $moderator->id,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit->handle($moderator, AuditAction::UserSuspended, $item, $owner, [
                'item_type' => $report->reportable_type,
                'item_id' => $report->reportable_id,
                'item' => Report::describe($item),
                'reports' => $count,
            ]);
        });
    }
}
