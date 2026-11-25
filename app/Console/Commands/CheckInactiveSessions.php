<?php

namespace App\Console\Commands;

use App\Flare\Models\UserLoginDuration;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckInactiveSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:inactive-sessions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checks for and updates - inactive sessions';

    /**
     * Close every open session that has been inactive for longer than the threshold and announce the change.
     *
     * @return void
     */
    public function handle(): void
    {
        $threshold = now()->subMinutes(30);

        $inactiveSessions = UserLoginDuration::whereNull('logged_out_at')
            ->whereNull('duration_in_seconds')
            ->get()
            ->filter(fn (UserLoginDuration $session): bool => $this->lastSeenAt($session)->lt($threshold));

        if ($inactiveSessions->isEmpty()) {
            return;
        }

        foreach ($inactiveSessions as $session) {
            $this->closeSession($session);
        }

        broadcast(new WhosPlayingStatisticsUpdated());
    }

    /**
     * Resolve the latest moment the session was seen, never earlier than its login time.
     *
     * @param UserLoginDuration $session
     * @return Carbon
     */
    private function lastSeenAt(UserLoginDuration $session): Carbon
    {
        return $session->last_heart_beat
            ->max($session->last_activity)
            ->max($session->logged_in_at);
    }

    /**
     * Close the session at the moment it was last seen and record how long it lasted.
     *
     * @param UserLoginDuration $session
     * @return void
     */
    private function closeSession(UserLoginDuration $session): void
    {
        $loggedOutAt = $this->lastSeenAt($session);

        $session->update([
            'logged_out_at' => $loggedOutAt,
            'duration_in_seconds' => $session->logged_in_at->diffInSeconds($loggedOutAt),
        ]);
    }
}
