<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Accounts\Policies\NotificationPolicy;
use App\Modules\Accounts\Policies\UserPolicy;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Policies\ListingPolicy;
use App\Modules\Moderation\Models\AuditLog;
use App\Modules\Moderation\Models\Block;
use App\Modules\Moderation\Models\Report;
use App\Modules\Moderation\Policies\AuditLogPolicy;
use App\Modules\Moderation\Policies\BlockPolicy;
use App\Modules\Moderation\Policies\ReportPolicy;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Requests\Policies\FoodRequestPolicy;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Policies\ReservationPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

// This file sets things up when the app starts.
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The User model lives in app/Models, so its module policy is registered here.
        Gate::policy(User::class, UserPolicy::class);

        // Issue #6: the permission rules for listings.
        Gate::policy(Listing::class, ListingPolicy::class);

        // Issue #8: the permission rules for reservations.
        Gate::policy(Reservation::class, ReservationPolicy::class);

        // Issue #10: the permission rules for in-app notifications.
        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);

        // Issue #11: the permission rules for requests on the board.
        Gate::policy(FoodRequest::class, FoodRequestPolicy::class);

        // Issue #12: the permission rules for reports, blocks and the audit log.
        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(Block::class, BlockPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        // Issue #12: save short names like "listing" in reports and the audit log,
        // instead of the full class name, so the saved data still makes sense if I move a class.
        Relation::morphMap(Report::TYPES);
    }
}
