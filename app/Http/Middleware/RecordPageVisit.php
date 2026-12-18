<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records each load of a player-facing page (see PageVisit::PAGES) for the admin's visit report.
 *
 * Only successful GET page loads count: redirects, form posts and the game page's JSON polls do
 * not. Admins and bots are left out. A failure to record is logged and never breaks the page.
 */
class RecordPageVisit
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldRecord($request, $response)) {
            $user = $request->user();

            rescue(fn () => PageVisit::query()->create([
                'page' => $request->route()->getName(),
                'user_id' => $user?->id,
                'visitor_key' => $user ? 'user:'.$user->id : 'guest:'.hash('sha256', $request->session()->getId()),
                'visited_at' => now(),
            ]));
        }

        return $response;
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        $user = $request->user();

        return $request->isMethod('GET')
            && $response->isSuccessful()
            && array_key_exists((string) $request->route()?->getName(), PageVisit::PAGES)
            && $request->hasSession()
            && ! $user?->is_admin
            && ! $user?->is_bot;
    }
}
