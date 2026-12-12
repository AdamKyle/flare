<?php

namespace App\Game\Info\WhosPlaying\Services;

use App\Flare\Models\User;
use App\Flare\Models\UserLoginDuration;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Database\Eloquent\Builder;

class WhosPlayingSummaryService
{
    /**
     * @param OnlineCharactersService $onlineCharactersService
     */
    public function __construct(private readonly OnlineCharactersService $onlineCharactersService) {}

    /**
     * Summarise how many characters are online and how many players signed up and logged in over time.
     *
     * @return array
     */
    public function summary(): array
    {
        return [
            'online_now' => $this->onlineCharactersService->countOnline(),
            'signup_summary' => $this->countSince(User::query(), 'created_at'),
            'login_summary' => $this->countSince(UserLoginDuration::query(), 'logged_in_at'),
        ];
    }

    /**
     * Count the records whose given column falls at or after the start of today, and within the last hour, month and year.
     *
     * @param Builder $query
     * @param string $column
     * @return array
     */
    private function countSince(Builder $query, string $column): array
    {
        return [
            'today' => $query->clone()->where($column, '>=', now()->startOfDay())->count(),
            'last_hour' => $query->clone()->where($column, '>=', now()->subHour())->count(),
            'last_month' => $query->clone()->where($column, '>=', now()->subDays(WhosPlayingPeriod::LAST_MONTH->value))->count(),
            'last_year' => $query->clone()->where($column, '>=', now()->subYear())->count(),
        ];
    }
}
