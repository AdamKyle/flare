<?php

namespace App\Flare\Listeners;

use App\Admin\Events\AdminStatisticsDashboardUpdated;
use App\Flare\Events\UpdateSiteStatisticsChart;
use App\Flare\Models\User;
use App\Flare\Models\UserSiteAccessStatistics;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Carbon\Carbon;
use Illuminate\Auth\Events\Login;

class UserLoggedInListener
{
    /**
     * Record the login, count it in the site access statistics and announce the change.
     *
     * @param Login $event
     * @return void
     */
    public function handle(Login $event): void
    {
        $this->recordLogin($event->user);
        $this->recordSiteAccess($event->user);
        $this->broadcastUpdates();
    }

    /**
     * Stamp the user's last login and keep accounts that have a playable character from being deleted.
     *
     * @param User $user
     * @return void
     */
    private function recordLogin(User $user): void
    {
        $user->last_logged_in = now();

        if (! is_null($user->character?->inventory)) {
            $user->will_be_deleted = false;
        }

        $user->save();
    }

    /**
     * Count the login in today's site access statistics, once per user per day.
     *
     * @param User $user
     * @return void
     */
    private function recordSiteAccess(User $user): void
    {
        $lastRecord = UserSiteAccessStatistics::orderBy('created_at', 'desc')->first();

        if (! $this->hasRecordForToday($lastRecord)) {
            $this->createStatistics(1, 0, [$user->ip_address], [$user->id]);

            return;
        }

        if (is_null($lastRecord->invalid_user_ids)) {
            $this->createStatistics($lastRecord->amount_signed_in + 1, $lastRecord->amount_registered, [$user->ip_address], [$user->id]);

            return;
        }

        if (in_array($user->id, $lastRecord->invalid_user_ids)) {
            return;
        }

        $this->createStatistics(
            $lastRecord->amount_signed_in + 1,
            $lastRecord->amount_registered,
            array_merge($lastRecord->invalid_ips ?? [], [$user->ip_address]),
            array_merge($lastRecord->invalid_user_ids, [$user->id]),
        );
    }

    /**
     * Determine whether the latest site access statistics record was created today.
     *
     * @param UserSiteAccessStatistics|null $lastRecord
     * @return bool
     */
    private function hasRecordForToday(?UserSiteAccessStatistics $lastRecord): bool
    {
        if (is_null($lastRecord)) {
            return false;
        }

        return ! $lastRecord->created_at->lt(Carbon::today(config('app.timezone')));
    }

    /**
     * Store a new site access statistics record.
     *
     * @param int $amountSignedIn
     * @param int $amountRegistered
     * @param array $invalidIps
     * @param array $invalidUserIds
     * @return void
     */
    private function createStatistics(int $amountSignedIn, int $amountRegistered, array $invalidIps, array $invalidUserIds): void
    {
        UserSiteAccessStatistics::create([
            'amount_signed_in' => $amountSignedIn,
            'amount_registered' => $amountRegistered,
            'invalid_ips' => $invalidIps,
            'invalid_user_ids' => $invalidUserIds,
        ]);
    }

    /**
     * Announce the updated statistics to the admin dashboard, the public page and the admin chart.
     *
     * @return void
     */
    private function broadcastUpdates(): void
    {
        broadcast(new AdminStatisticsDashboardUpdated());
        broadcast(new WhosPlayingStatisticsUpdated());

        $adminUser = User::with('roles')->whereHas('roles', function ($query) {
            $query->where('name', 'Admin');
        })->first();

        if (is_null($adminUser)) {
            return;
        }

        broadcast(new UpdateSiteStatisticsChart($adminUser));
    }
}
