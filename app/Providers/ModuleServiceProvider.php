<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Loads each feature module in app/Modules.
 *
 * A module can have any of these folders, and each one is loaded if it exists:
 *   routes/web.php          web routes (with the "web" middleware)
 *   resources/views         views, used as "modulename::view" (e.g. "listings::index")
 *   database/migrations     migrations, run by "php artisan migrate"
 *   Console/Commands        Artisan commands
 */
class ModuleServiceProvider extends ServiceProvider
{
    // This runs when the app starts.
    public function boot(): void
    {
        // Find the app/Modules folder.
        $modulesPath = app_path('Modules');

        // If there isn't one, there's nothing to load.
        if (! is_dir($modulesPath)) {
            return;
        }

        // Load each module folder inside it, one by one.
        foreach (glob($modulesPath.'/*', GLOB_ONLYDIR) as $modulePath) {
            $this->loadModule($modulePath);
        }
    }

    /**
     * Load one module's routes, views and migrations.
     */
    public function loadModule(string $modulePath): void
    {
        // The folder name, in lower case, is the view namespace.
        $name = Str::lower(basename($modulePath));

        // If the module has a routes file, load its web addresses.
        // (Skipped if Laravel has already saved all routes in a cache.)
        $routes = $modulePath.'/routes/web.php';
        if (is_file($routes) && ! $this->app->routesAreCached()) {
            Route::middleware('web')->group($routes);
        }

        // If the module has views, load them under the module's name.
        $views = $modulePath.'/resources/views';
        if (is_dir($views)) {
            $this->loadViewsFrom($views, $name);
        }

        // If the module has migrations, include them when I run "php artisan migrate".
        $migrations = $modulePath.'/database/migrations';
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }

        // Each file in Console/Commands is one command class, e.g.
        // app/Modules/Reservations/Console/Commands/Foo.php is App\Modules\Reservations\Console\Commands\Foo.
        $commands = $modulePath.'/Console/Commands';
        if (is_dir($commands) && $this->app->runningInConsole()) {
            // Work out the start of the class name for this module's commands.
            $namespace = 'App\\Modules\\'.basename($modulePath).'\\Console\\Commands\\';

            // Register each command file so I can run it in the terminal.
            foreach (glob($commands.'/*.php') as $file) {
                $this->commands([$namespace.basename($file, '.php')]);
            }
        }
    }
}
