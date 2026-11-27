<?php

namespace App\Flare\Middleware;

use App\Flare\Models\UserLoginDuration;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackSessionLifeMiddleware
{
    /**
     * Close the player's open session once they have been inactive for the session lifetime, otherwise record the heartbeat time.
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

        $now = now();
        $lastActivity = $this->resolveLastActivity($foundLoginDetails, $now);

        if ($lastActivity->diffInMinutes($now) >= (int) config('session.lifetime')) {
            $this->endExpiredSession($foundLoginDetails, $lastActivity);

            return $next($request);
        }

        $foundLoginDetails->update([
            'last_heart_beat' => $now,
        ]);

        return $next($request);
    }

    /**
     * Resolve the player's latest confirmed activity, kept between the login time and now.
     *
     * @param UserLoginDuration $loginDuration
     * @param Carbon $now
     * @return Carbon
     */
    private function resolveLastActivity(UserLoginDuration $loginDuration, Carbon $now): Carbon
    {
        $recordedActivities = collect([
            $loginDuration->last_activity,
            $loginDuration->last_heart_beat,
        ])->filter();

        $latestRecordedActivity = $recordedActivities->sortByDesc(fn (Carbon $activity): int => $activity->getTimestamp())->first();
        $lastActivity = $latestRecordedActivity ?? $loginDuration->logged_in_at;

        if ($lastActivity->lt($loginDuration->logged_in_at)) {
            $lastActivity = $loginDuration->logged_in_at;
        }

        if ($lastActivity->gt($now)) {
            $lastActivity = $now;
        }

        return $lastActivity;
    }

    /**
     * End the player's expired session at their last confirmed activity, log them out and tell the statistics channel.
     *
     * @param UserLoginDuration $loginDuration
     * @param Carbon $loggedOutAt
     * @return void
     */
    private function endExpiredSession(UserLoginDuration $loginDuration, Carbon $loggedOutAt): void
    {
        $loginDuration->update([
            'logged_out_at' => $loggedOutAt,
            'duration_in_seconds' => $loginDuration->logged_in_at->diffInSeconds($loggedOutAt),
        ]);

        Auth::logout();

        broadcast(new WhosPlayingStatisticsUpdated);
    }
}
