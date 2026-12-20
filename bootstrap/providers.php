<?php

use App\Providers\AppServiceProvider;
use App\Providers\ModuleServiceProvider;

// The setup files that run when the app starts.
// ModuleServiceProvider is mine. It loads everything in app/Modules.
return [
    AppServiceProvider::class,
    ModuleServiceProvider::class,
];
