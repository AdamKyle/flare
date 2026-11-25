<?php

namespace App\Game\Info\WhosPlaying\Services;

use App\Flare\Models\UserLoginDuration;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Support\Carbon;

class SessionLengthChartService
{
    /**
     * Chart the average completed session length in minutes for every day of the period, today included.
     *
     * @param WhosPlayingPeriod $period
     * @return array
     */
    public function sessionLength(WhosPlayingPeriod $period): array
    {
        $firstDay = now()->subDays($period->value)->startOfDay();
        $averages = $this->averageMinutesByDay($firstDay);

        $labels = [];
        $data = [];

        for ($day = $firstDay->copy(); $day->lte(now()); $day->addDay()) {
            $label = $day->format('Y-m-d');

            $labels[] = $label;
            $data[] = $averages[$label] ?? 0.0;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Average the completed session minutes of every day since the first day, keyed by date.
     *
     * @param Carbon $firstDay
     * @return array
     */
    private function averageMinutesByDay(Carbon $firstDay): array
    {
        return UserLoginDuration::query()
            ->selectRaw('DATE(logged_in_at) as day, AVG(duration_in_seconds) / 60 as minutes')
            ->withCasts(['minutes' => 'float'])
            ->where('duration_in_seconds', '>', 0)
            ->where('logged_in_at', '>=', $firstDay)
            ->groupBy('day')
            ->get()
            ->pluck('minutes', 'day')
            ->all();
    }
}
