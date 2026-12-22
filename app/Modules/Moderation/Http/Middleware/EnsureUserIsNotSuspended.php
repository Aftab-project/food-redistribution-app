<?php

namespace App\Modules\Moderation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Issue #12: runs on every web page. If the logged-in person has been suspended,
// log them out and send them to the login page with a message. This means a suspended
// person can't post, reserve or report, even if they were logged in when it happened.
class EnsureUserIsNotSuspended
{
    // The message shown on the login page. LoginRequest uses it too.
    public const MESSAGE = 'Your account has been suspended by a moderator, so you can\'t log in.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => self::MESSAGE]);
        }

        return $next($request);
    }
}
