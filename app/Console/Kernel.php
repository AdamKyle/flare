<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

/**
 * @codeCoverageIgnore
 */
class Kernel extends ConsoleKernel
{
    /**
     * Register the application's scheduled commands.
     *
     * @param Schedule $schedule
     * @return void
     */
    // protected: overrides ConsoleKernel::schedule(), whose visibility cannot be narrowed.
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('delete:flagged-users')->monthly()->timezone(config('app.timezone'));

        $schedule->command('clear:celestials')->hourly()->timezone(config('app.timezone'));

        $schedule->command('clean:market-history')->cron('0 2 * */3 *')->timezone(config('app.timezone'));

        $schedule->command('flag:users-for-deletion')->cron('0 2 * */5 *')->timezone(config('app.timezone'));

        $schedule->command('clean:chat')->cron('0 2 * */3 *')->timezone(config('app.timezone'));

        $schedule->command('clean:historical-system-logs')
            ->cron('0 2 1 * *')
            ->timezone(config('app.timezone'))
            ->withoutOverlapping();

        $schedule->command('reset:weekly-fights')->cron('0 3 * * 0')->timezone(config('app.timezone'));

        $schedule->command('clean:kingdomLogs')->weeklyOn(1, '2:00')->timezone(config('app.timezone'));

        $schedule->command('unlock:market-listings')->dailyAt('02:20')->timezone(config('app.timezone'));

        $schedule->command('cleanup:unused-items')->dailyAt('03:00')->timezone(config('app.timezone'));

        $schedule->command('generate:scheduled-events')->dailyAt('04:00')->timezone(config('app.timezone'));

        $schedule->command('reset:timers')->everyMinute();

        $schedule->command('update:kingdoms')->hourly()->timezone(config('app.timezone'));

        $schedule->command('reset:capital-city-walking-status')->dailyAt('23:59')->timezone(config('app.timezone'));

        $schedule->command('daily:gold-dust')->dailyAt('12:00')->timezone(config('app.timezone'));

        $schedule->command('reset:daily-raid-attack-limits')->dailyAt('04:00')->timezone(config('app.timezone'));

        $schedule->command('process:scheduled-events')->everyFiveMinutes()->timezone(config('app.timezone'));

        $schedule->command('ressurect:raid-boss')->weekly()->timezone(config('app.timezone'));

        $schedule->command('end:scheduled-event')->everyFiveMinutes()->timezone(config('app.timezone'));

        $schedule->command('restart:global-event-goal')->hourly()->timezone(config('app.timezone'));
    }

    /**
     * Load the application's command directories and the console routes file.
     *
     * @return void
     */
    // protected: overrides ConsoleKernel::commands(), whose visibility cannot be narrowed.
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
