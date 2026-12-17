<?php

namespace Tests\Feature\Game\Info\WhosPlaying\Controllers\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateUserSiteAccessStatistics;

class WhosPlayingChartControllerTest extends TestCase
{
    use CreateUserSiteAccessStatistics, RefreshDatabase;

    public function test_charts_the_logins_and_sign_ups_of_each_day_in_the_period(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->createUserSiteAccessStatistics([
            'amount_signed_in' => 5,
            'amount_registered' => 2,
            'created_at' => '2026-01-01 10:00:00',
        ]);

        $response = $this->getJson('/api/information/whos-playing/activity?period=14');

        $response->assertOk();
        $response->assertJsonCount(15, 'labels');
        $response->assertJsonPath('logins.14', 5);
        $response->assertJsonPath('sign_ups.14', 2);
    }

    public function test_charts_the_activity_over_seven_days_by_default(): void
    {
        $this->travelTo('2026-01-08 12:00:00');

        $response = $this->getJson('/api/information/whos-playing/activity');

        $response->assertOk();
        $response->assertJsonCount(8, 'labels');
        $response->assertJsonPath('labels.0', '2026-01-01');
    }

    public function test_rejects_the_online_now_period_for_the_activity_chart(): void
    {
        $response = $this->getJson('/api/information/whos-playing/activity?period=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
    }
}
