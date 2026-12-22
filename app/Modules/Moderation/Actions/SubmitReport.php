<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\Report;
use Illuminate\Database\Eloquent\Model;

// Issue #12: saves a report about a listing, a listing photo or a request.
// ReportItemRequest has already checked the person can report it and hasn't before.
class SubmitReport
{
    public function handle(User $reporter, Model $item, array $data): Report
    {
        $report = new Report([
            'reason' => $data['reason'],
            // An empty note is saved as nothing (null).
            'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
        ]);
        $report->user_id = $reporter->id;
        // Links the report to the item, saving its short type name and id.
        $report->reportable()->associate($item);
        $report->status = ReportStatus::Open;
        $report->save();

        return $report;
    }
}
