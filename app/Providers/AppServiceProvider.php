<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Accounts\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}
