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
    public function boot(): void
    {
        $modulesPath = app_path('Modules');

        if (! is_dir($modulesPath)) {
            return;
        }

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

        $routes = $modulePath.'/routes/web.php';
        if (is_file($routes) && ! $this->app->routesAreCached()) {
            Route::middleware('web')->group($routes);
        }

        $views = $modulePath.'/resources/views';
        if (is_dir($views)) {
            $this->loadViewsFrom($views, $name);
        }

        $migrations = $modulePath.'/database/migrations';
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }

        // Each file in Console/Commands is one command class, e.g.
        // app/Modules/Reservations/Console/Commands/Foo.php is App\Modules\Reservations\Console\Commands\Foo.
        $commands = $modulePath.'/Console/Commands';
        if (is_dir($commands) && $this->app->runningInConsole()) {
            $namespace = 'App\\Modules\\'.basename($modulePath).'\\Console\\Commands\\';

            foreach (glob($commands.'/*.php') as $file) {
                $this->commands([$namespace.basename($file, '.php')]);
            }
        }
    }
}
