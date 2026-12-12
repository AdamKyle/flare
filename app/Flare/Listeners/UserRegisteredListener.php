<?php

namespace App\Flare\Listeners;

use App\Admin\Events\AdminStatisticsDashboardUpdated;
use App\Flare\Events\UpdateSiteStatisticsChart;
use App\Flare\Models\User;
use App\Flare\Models\UserSiteAccessStatistics;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Builder;

class UserRegisteredListener
{
    /**
     * Records the registration in the site statistics and broadcasts the updates.
     *
     * @param Registered $event
     * @return void
     */
    public function handle(Registered $event): void
    {
        $lastRecord = UserSiteAccessStatistics::orderBy('created_at', 'desc')->first();

        $this->recordRegistration($event->user, $lastRecord);
        $this->broadcastStatistics();
    }

    /**
     * Creates the statistics record for the registration, unless the user is already recorded today.
     *
     * @param User $user
     * @param UserSiteAccessStatistics|null $lastRecord
     * @return void
     */
    private function recordRegistration(User $user, ?UserSiteAccessStatistics $lastRecord): void
    {
        if (! $this->hasRecordForToday($lastRecord)) {
            $this->createStatistics(1, 1, [$user->ip_address], [$user->id]);

            return;
        }

        if (is_null($lastRecord->invalid_user_ids)) {
            $this->createStatistics($lastRecord->amount_signed_in + 1, $lastRecord->amount_registered + 1, [$user->ip_address], [$user->id]);

            return;
        }

        if (in_array($user->id, $lastRecord->invalid_user_ids)) {
            return;
        }

        $this->createStatistics(
            $lastRecord->amount_signed_in + 1,
            $lastRecord->amount_registered + 1,
            array_merge($lastRecord->invalid_ips ?? [], [$user->ip_address]),
            array_merge($lastRecord->invalid_user_ids, [$user->id]),
        );
    }

    /**
     * Whether a statistics record already exists for today.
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
     * Creates a statistics record.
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
     * Broadcasts the admin dashboard update, and the chart update when an admin exists.
     *
     * @return void
     */
    private function broadcastStatistics(): void
    {
        broadcast(new AdminStatisticsDashboardUpdated());

        $adminUser = User::whereHas('roles', function (Builder $query): void {
            $query->where('name', 'Admin');
        })->first();

        if (is_null($adminUser)) {
            return;
        }

        broadcast(new UpdateSiteStatisticsChart($adminUser));
    }
}
