<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Game\Info\WhosPlaying\Services\ActivityChartService;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateUserSiteAccessStatistics;

class ActivityChartServiceTest extends TestCase
{
    use CreateUserSiteAccessStatistics, RefreshDatabase;

    public function test_charts_logins_and_sign_ups_against_the_same_days(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->createUserSiteAccessStatistics([
            'amount_signed_in' => 5,
            'amount_registered' => 2,
            'created_at' => '2026-01-01 10:00:00',
        ]);

        $chart = resolve(ActivityChartService::class)->activity(WhosPlayingPeriod::LAST_SEVEN_DAYS);

        $this->assertSame([
            'labels' => ['2025-12-25', '2025-12-26', '2025-12-27', '2025-12-28', '2025-12-29', '2025-12-30', '2025-12-31', '2026-01-01'],
            'logins' => [0, 0, 0, 0, 0, 0, 0, 5],
            'sign_ups' => [0, 0, 0, 0, 0, 0, 0, 2],
        ], $chart);
    }

    public function test_charts_the_last_month_from_thirty_one_days_ago(): void
    {
        $this->travelTo('2026-03-01 12:00:00');
        $this->createUserSiteAccessStatistics([
            'amount_signed_in' => 4,
            'amount_registered' => 1,
            'created_at' => '2026-01-29 10:00:00',
        ]);

        $chart = resolve(ActivityChartService::class)->activity(WhosPlayingPeriod::LAST_MONTH);

        $this->assertSame([
            'labels' => ['2026-01-29', '2026-01-30', '2026-01-31', '2026-02-01', '2026-02-02', '2026-02-03', '2026-02-04', '2026-02-05', '2026-02-06', '2026-02-07', '2026-02-08', '2026-02-09', '2026-02-10', '2026-02-11', '2026-02-12', '2026-02-13', '2026-02-14', '2026-02-15', '2026-02-16', '2026-02-17', '2026-02-18', '2026-02-19', '2026-02-20', '2026-02-21', '2026-02-22', '2026-02-23', '2026-02-24', '2026-02-25', '2026-02-26', '2026-02-27', '2026-02-28', '2026-03-01'],
            'logins' => array_merge([4], array_fill(0, 31, 0)),
            'sign_ups' => array_merge([1], array_fill(0, 31, 0)),
        ], $chart);
    }
}
