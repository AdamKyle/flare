<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Flare\Services\SiteAccessStatisticService;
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

        $chart = (new ActivityChartService(new SiteAccessStatisticService))->activity(WhosPlayingPeriod::LAST_SEVEN_DAYS);

        $this->assertSame([
            'labels' => ['2025-12-25', '2025-12-26', '2025-12-27', '2025-12-28', '2025-12-29', '2025-12-30', '2025-12-31', '2026-01-01'],
            'logins' => [0, 0, 0, 0, 0, 0, 0, 5],
            'sign_ups' => [0, 0, 0, 0, 0, 0, 0, 2],
        ], $chart);
    }
}
