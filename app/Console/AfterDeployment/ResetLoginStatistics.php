<?php

namespace App\Console\AfterDeployment;

use App\Flare\Models\UserLoginDuration;
use App\Flare\Models\UserSiteAccessStatistics;
use Illuminate\Console\Command;

class ResetLoginStatistics extends Command
{
    protected $signature = 'login-statistics:reset';

    protected $description = 'Deletes every login duration and site access statistic so time played and sign-in counts start clean.';

    /**
     * Delete every login duration and site access statistic and report each count.
     *
     * @return int
     */
    public function handle(): int
    {
        $loginDurationsDeleted = UserLoginDuration::query()->delete();
        $siteAccessStatisticsDeleted = UserSiteAccessStatistics::query()->delete();

        $this->line('User login durations deleted: '.$loginDurationsDeleted);
        $this->line('User site access statistics deleted: '.$siteAccessStatisticsDeleted);
        $this->line('Login statistics reset complete.');

        return self::SUCCESS;
    }
}
