<?php

namespace App\Flare\Middleware;

use App\Flare\Models\UserLoginDuration;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackSessionLifeMiddleware
{
    /**
     * Record the heartbeat time on the player's open session.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || Auth::user()->hasRole('Admin')) {
            return $next($request);
        }

        $foundLoginDetails = UserLoginDuration::where('user_id', Auth::id())
            ->whereNull('logged_out_at')
            ->whereNull('duration_in_seconds')
            ->latest('logged_in_at')
            ->first();

        if (is_null($foundLoginDetails)) {
            return $next($request);
        }

        $foundLoginDetails->update([
            'last_heart_beat' => now(),
        ]);

        return $next($request);
    }
}
