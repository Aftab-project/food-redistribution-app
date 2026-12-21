<?php

namespace App\Modules\Requests\Jobs;

use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

// Issue #11: the scheduler runs this to close requests whose end date has passed.
// The end day itself still counts as open. Running it twice changes nothing the second time.
class CloseExpiredRequests implements ShouldQueue
{
    // Queueable lets Laravel put this job on the database queue.
    use Queueable;

    public function handle(): void
    {
        // One UPDATE for all of them.
        FoodRequest::query()
            ->where('status', FoodRequestStatus::Open->value)
            ->whereDate('ends_on', '<', today())
            ->update(['status' => FoodRequestStatus::Closed->value, 'updated_at' => now()]);
    }
}
