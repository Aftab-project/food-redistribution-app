<?php

use App\Modules\Moderation\Http\Middleware\EnsureUserIsNotSuspended;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// This file starts the app and sets up the basics.
return Application::configure(basePath: dirname(__DIR__))
    // Where the web addresses and terminal commands are listed.
    // "/up" is a simple page that shows the app is running.
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Extra steps every request goes through.
    ->withMiddleware(function (Middleware $middleware): void {
        // Issue #12: on every web page, log out anyone who has been suspended.
        $middleware->web(append: [EnsureUserIsNotSuspended::class]);
    })
    // When something goes wrong, send the error as JSON (not a web page)
    // if the request was for data rather than a page.
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
