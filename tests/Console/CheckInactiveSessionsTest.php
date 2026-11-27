<?php

namespace Tests\Console;

use App\Flare\Models\UserLoginDuration;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class CheckInactiveSessionsTest extends TestCase
{
    use CreateUser, CreateUserLoginDuration, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 30]);
    }

    public function test_ends_a_stale_session_one_session_lifetime_after_its_last_activity(): void
    {
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 10:30:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $session = UserLoginDuration::find($session->id);

        $this->assertSame('2026-01-01 11:30:00', $session->logged_out_at->toDateTimeString());
        $this->assertSame(5400, $session->duration_in_seconds);
    }

    public function test_leaves_a_fresh_session_open(): void
    {
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertNull(UserLoginDuration::find($session->id)->logged_out_at);
    }

    public function test_ends_the_session_one_session_lifetime_after_the_login_time_when_the_last_activity_precedes_it(): void
    {
        config(['session.lifetime' => 60]);
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 09:00:00',
            'last_activity' => '2026-01-01 09:00:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $session = UserLoginDuration::find($session->id);

        $this->assertSame('2026-01-01 11:00:00', $session->logged_out_at->toDateTimeString());
        $this->assertSame(3600, $session->duration_in_seconds);
    }

    public function test_broadcasts_the_statistics_update_when_a_session_was_closed(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 10:30:00',
            'last_activity' => '2026-01-01 10:30:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertNotNull(UserLoginDuration::find($session->id)->logged_out_at);
        Event::assertDispatchedTimes(WhosPlayingStatisticsUpdated::class, 1);
    }

    public function test_does_not_broadcast_when_no_session_was_closed(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertNull(UserLoginDuration::find($session->id)->logged_out_at);
        Event::assertNotDispatched(WhosPlayingStatisticsUpdated::class);
    }

    public function test_ends_a_stale_session_one_session_lifetime_after_its_last_heart_beat_when_it_is_later_than_the_last_activity(): void
    {
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 10:30:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertSame('2026-01-01 11:30:00', UserLoginDuration::find($session->id)->logged_out_at->toDateTimeString());
    }

    public function test_leaves_a_session_open_while_it_was_last_seen_inside_the_session_lifetime(): void
    {
        config(['session.lifetime' => 60]);
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:15:00',
            'last_activity' => '2026-01-01 11:15:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertNull(UserLoginDuration::find($session->id)->logged_out_at);
    }

    public function test_leaves_a_session_open_when_it_was_last_seen_exactly_one_session_lifetime_ago(): void
    {
        config(['session.lifetime' => 60]);
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertNull(UserLoginDuration::find($session->id)->logged_out_at);
    }

    public function test_leaves_a_session_open_when_its_last_activity_is_in_the_future(): void
    {
        $session = $this->createUserLoginDuration([
            'user_id' => $this->createUser()->id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 13:00:00',
            'last_activity' => '2026-01-01 13:00:00',
        ]);

        $this->artisan('check:inactive-sessions')->assertExitCode(0);

        $this->assertNull(UserLoginDuration::find($session->id)->logged_out_at);
    }
}
