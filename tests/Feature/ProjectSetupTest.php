<?php

use App\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\DB;

// Sprint 0 checks: PostGIS, the module loader and the queue driver.

it('has the PostGIS extension enabled', function () {
    $installed = DB::table('pg_extension')->where('extname', 'postgis')->exists();

    expect($installed)->toBeTrue();
});

it('has all seven module folders', function (string $module) {
    expect(is_dir(app_path("Modules/{$module}")))->toBeTrue();
})->with(['Accounts', 'Listings', 'Matching', 'Reservations', 'Requests', 'Moderation', 'Assistant']);

it('loads a module\'s routes and views', function () {
    app()->getProvider(ModuleServiceProvider::class)
        ->loadModule(base_path('tests/Fixtures/Modules/Example'));

    $this->get('/example-module')
        ->assertOk()
        ->assertSee('Hello from the Example module');
});

it('loads a module\'s migrations', function () {
    $path = base_path('tests/Fixtures/Modules/Example/database/migrations');

    app()->getProvider(ModuleServiceProvider::class)
        ->loadModule(base_path('tests/Fixtures/Modules/Example'));

    expect(app('migrator')->paths())->toContain($path);
});

it('uses the database queue by default, with a jobs table', function () {
    // phpunit.xml uses "sync" while testing, so check the settings files instead.
    expect(file_get_contents(base_path('.env.example')))->toContain('QUEUE_CONNECTION=database')
        ->and(file_get_contents(config_path('queue.php')))->toContain("env('QUEUE_CONNECTION', 'database')")
        ->and(DB::getSchemaBuilder()->hasTable('jobs'))->toBeTrue();
});
