<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Moderation\Actions\DismissReports;
use App\Modules\Moderation\Actions\RemoveReportedItem;
use App\Modules\Moderation\Actions\SuspendUser;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #12: the moderation queue and its three buttons: dismiss, remove the item,
// and suspend the person who posted it. Only moderators and admins (ReportPolicy).
// Each button acts on every open report about the same item at once.
class ModerationQueueController extends Controller
{
    // The queue: one entry per reported item, oldest report first.
    public function index(): View
    {
        Gate::authorize('viewAny', Report::class);

        // All open reports, with each item loaded (and a photo's listing, for its title).
        $reports = Report::query()
            ->where('status', ReportStatus::Open->value)
            ->with('reportable')
            ->oldest()
            ->oldest('id')
            ->get();

        // Put the reports about the same item together. The first report in each group
        // is the oldest, and the buttons use it.
        $items = $reports->groupBy(fn (Report $report) => $report->reportable_type.':'.$report->reportable_id);

        return view('moderation::queue', ['items' => $items]);
    }

    // Dismiss every open report about the item.
    public function dismiss(Request $request, Report $report, DismissReports $action): RedirectResponse
    {
        Gate::authorize('dismiss', $report);

        $action->handle($report, $request->user());

        return redirect()->route('moderation.queue')->with('status', 'Reports dismissed.');
    }

    // Remove the item: withdraw the listing, close the request or delete the photo.
    public function remove(Request $request, Report $report, RemoveReportedItem $action): RedirectResponse
    {
        Gate::authorize('remove', $report);

        $action->handle($report, $request->user());

        return redirect()->route('moderation.queue')->with('status', 'Item removed.');
    }

    // Suspend the person who posted the item.
    public function suspend(Request $request, Report $report, SuspendUser $action): RedirectResponse
    {
        Gate::authorize('suspend', $report);

        $action->handle($report, $request->user());

        return redirect()->route('moderation.queue')->with('status', 'User suspended.');
    }
}
