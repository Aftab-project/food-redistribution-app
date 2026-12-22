<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\Report;
use Illuminate\Support\Facades\DB;

// Issue #12: a moderator decides an item is fine, so every open report about it is dismissed.
class DismissReports
{
    public function __construct(private RecordAudit $audit) {}

    public function handle(Report $report, User $moderator): void
    {
        DB::transaction(function () use ($report, $moderator) {
            // Close every open report about the same item, and count them.
            $count = $report->openReportsForSameItem()->update([
                'status' => ReportStatus::Dismissed->value,
                'resolved_by' => $moderator->id,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            // The item may have been deleted by its owner since it was reported.
            $item = $report->reportable;

            $this->audit->handle($moderator, AuditAction::ReportsDismissed, $item, $report->itemOwner(), [
                'item_type' => $report->reportable_type,
                'item_id' => $report->reportable_id,
                'item' => $item ? Report::describe($item) : null,
                'reports' => $count,
            ]);
        });
    }
}
