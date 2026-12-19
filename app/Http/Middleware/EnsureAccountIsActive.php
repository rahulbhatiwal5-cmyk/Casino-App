<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a real player the admin has blocked, on their very next request.
 *
 * Bots are skipped: "inactive" only means a bot stops betting, and bots never sign in anyway.
 */
class EnsureAccountIsActive
{
    public const BLOCKED_MESSAGE = 'Your account has been blocked. Please contact support.';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isBlocked()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => self::BLOCKED_MESSAGE], Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('login')->withErrors(['mobile' => self::BLOCKED_MESSAGE]);
    }
}
