<?php

namespace Tests\Unit\Flare\Middleware;

use App\Flare\Middleware\TrackSessionLifeMiddleware;
use App\Flare\Models\UserLoginDuration;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Tests\Traits\CreateRole;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class TrackSessionLifeMiddlewareTest extends TestCase
{
    use CreateRole, CreateUser, CreateUserLoginDuration, RefreshDatabase;

    public function test_active_request_updates_only_the_heartbeat_time(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->last_heart_beat->equalTo(now()));
        $this->assertTrue($session->last_activity->equalTo(now()->subMinute()));
    }

    public function test_session_with_activity_exactly_one_string_configured_lifetime_old_is_closed(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => '60']);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subMinutes(60), 'last_heart_beat' => now()->subMinutes(60)]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertNotNull($session->refresh()->logged_out_at);
    }

    public function test_session_with_activity_one_second_inside_a_string_configured_lifetime_stays_open(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => '60']);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subMinutes(60)->addSecond(), 'last_heart_beat' => now()->subMinutes(60)->addSecond()]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertNull($session->refresh()->logged_out_at);
    }

    public function test_session_with_activity_one_second_past_a_string_configured_lifetime_is_closed(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => '60']);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subMinutes(60)->subSecond(), 'last_heart_beat' => now()->subMinutes(60)->subSecond()]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertNotNull($session->refresh()->logged_out_at);
    }

    public function test_session_with_activity_one_hour_old_stays_open_under_a_longer_string_configured_lifetime(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => '90']);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subMinutes(60), 'last_heart_beat' => now()->subMinutes(60)]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertNull($session->refresh()->logged_out_at);
    }

    public function test_old_login_with_recent_activity_remains_authenticated(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subDay(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue(Auth::check());
    }

    public function test_expired_session_closes_at_latest_activity_boundary(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subHour(), 'last_heart_beat' => now()->subHours(2)]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->logged_out_at->equalTo(now()->subHour()));
    }

    public function test_expired_session_is_not_extended_to_request_time(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subHour(), 'last_heart_beat' => now()->subHour()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertFalse($session->refresh()->logged_out_at->equalTo(now()));
    }

    public function test_expired_session_duration_matches_persisted_end(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subHour(), 'last_heart_beat' => now()->subHour()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $session->refresh();
        $this->assertSame((int) $session->logged_in_at->diffInSeconds($session->logged_out_at), $session->duration_in_seconds);
    }

    public function test_expired_session_end_cannot_precede_login(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subHours(2), 'last_heart_beat' => now()->subHours(2)]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->logged_out_at->equalTo($session->logged_in_at));
    }

    public function test_expired_session_tells_the_public_statistics_channel_the_player_left(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(3), 'last_activity' => now()->subHour(), 'last_heart_beat' => now()->subHour()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        Event::assertDispatchedTimes(WhosPlayingStatisticsUpdated::class, 1);
    }

    public function test_active_session_does_not_tell_the_public_statistics_channel_anything(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        Event::assertNotDispatched(WhosPlayingStatisticsUpdated::class);
    }

    public function test_no_open_session_exits_without_creating_a_record(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertSame(0, UserLoginDuration::where('user_id', $user->id)->count());
    }

    public function test_unauthenticated_requests_pass_through_without_tracking(): void
    {
        $response = (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
    }

    public function test_admin_requests_pass_through_without_tracking(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $this->createAdminRole();
        $user->assignRole('Admin');
        $this->actingAs($user);

        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->last_heart_beat->equalTo(now()->subMinute()));
    }

    public function test_future_dated_activity_does_not_expire_the_session_and_the_heartbeat_time_is_now(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->addHour(), 'last_heart_beat' => now()->addHour()]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->last_heart_beat->equalTo(now()));
    }

    public function test_closed_session_is_not_rewritten(): void
    {
        Carbon::setTestNow('2026-07-19 12:00:00');
        $user = $this->createUser();
        $loggedOutAt = now()->subHour();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(2), 'logged_out_at' => $loggedOutAt, 'duration_in_seconds' => 3600, 'last_activity' => $loggedOutAt, 'last_heart_beat' => $loggedOutAt]);
        $this->actingAs($user);

        (new TrackSessionLifeMiddleware())->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->logged_out_at->equalTo($loggedOutAt));
    }
}
