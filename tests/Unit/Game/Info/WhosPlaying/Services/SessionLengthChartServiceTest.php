<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Game\Info\WhosPlaying\Services\SessionLengthChartService;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class SessionLengthChartServiceTest extends TestCase
{
    use CreateUser, CreateUserLoginDuration, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
    }

    public function test_averages_the_completed_session_minutes_of_each_day(): void
    {
        $firstUser = $this->createUser();
        $secondUser = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $firstUser->id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);
        $this->createUserLoginDuration([
            'user_id' => $secondUser->id,
            'logged_in_at' => '2026-01-01 09:00:00',
            'logged_out_at' => '2026-01-01 09:30:00',
            'last_heart_beat' => '2026-01-01 09:30:00',
            'last_activity' => '2026-01-01 09:30:00',
            'duration_in_seconds' => 1800,
        ]);
        $this->createUserLoginDuration([
            'user_id' => $secondUser->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'logged_out_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 10:00:00',
            'last_activity' => '2026-01-01 10:00:00',
            'duration_in_seconds' => 0,
        ]);

        $chart = resolve(SessionLengthChartService::class)->sessionLength(WhosPlayingPeriod::LAST_SEVEN_DAYS);

        $this->assertSame(20.0, $chart['data'][7]);
    }

    public function test_has_a_label_for_every_day_and_zero_minutes_for_days_without_sessions(): void
    {
        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);

        $chart = resolve(SessionLengthChartService::class)->sessionLength(WhosPlayingPeriod::LAST_SEVEN_DAYS);

        $this->assertSame([
            'labels' => ['2025-12-25', '2025-12-26', '2025-12-27', '2025-12-28', '2025-12-29', '2025-12-30', '2025-12-31', '2026-01-01'],
            'data' => [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 10.0],
        ], $chart);
    }
}
