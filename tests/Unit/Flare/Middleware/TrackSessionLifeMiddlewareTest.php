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

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-19 12:00:00');
        config(['session.lifetime' => 30]);
    }

    public function test_active_request_updates_only_the_heartbeat_time(): void
    {
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->last_heart_beat->equalTo(now()));
        $this->assertTrue($session->last_activity->equalTo(now()->subMinute()));
    }

    public function test_activity_older_than_the_session_lifetime_does_not_close_the_session(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(5), 'last_activity' => now()->subHours(3), 'last_heart_beat' => now()->subHours(3)]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $session->refresh();
        $this->assertNull($session->logged_out_at);
        $this->assertNull($session->duration_in_seconds);
        $this->assertTrue($session->last_heart_beat->equalTo(now()));
        $this->assertTrue(Auth::check());
        Event::assertNotDispatched(WhosPlayingStatisticsUpdated::class);
    }

    public function test_old_login_with_recent_activity_remains_authenticated(): void
    {
        $user = $this->createUser();
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subDay(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue(Auth::check());
    }

    public function test_active_session_does_not_tell_the_public_statistics_channel_anything(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);
        $user = $this->createUser();
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        Event::assertNotDispatched(WhosPlayingStatisticsUpdated::class);
    }

    public function test_no_open_session_exits_without_creating_a_record(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertSame(0, UserLoginDuration::where('user_id', $user->id)->count());
    }

    public function test_unauthenticated_requests_pass_through_without_tracking(): void
    {
        $response = resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
    }

    public function test_admin_requests_pass_through_without_tracking(): void
    {
        $user = $this->createUser();
        $this->createAdminRole();
        $user->assignRole('Admin');
        $this->actingAs($user);

        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->subMinute(), 'last_heart_beat' => now()->subMinute()]);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->last_heart_beat->equalTo(now()->subMinute()));
    }

    public function test_future_dated_activity_does_not_expire_the_session_and_the_heartbeat_time_is_now(): void
    {
        $user = $this->createUser();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHour(), 'last_activity' => now()->addHour(), 'last_heart_beat' => now()->addHour()]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->last_heart_beat->equalTo(now()));
    }

    public function test_closed_session_is_not_rewritten(): void
    {
        $user = $this->createUser();
        $loggedOutAt = now()->subHour();
        $session = $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => now()->subHours(2), 'logged_out_at' => $loggedOutAt, 'duration_in_seconds' => 3600, 'last_activity' => $loggedOutAt, 'last_heart_beat' => $loggedOutAt]);
        $this->actingAs($user);

        resolve(TrackSessionLifeMiddleware::class)->handle(Request::create('/game', 'GET'), fn () => response('ok'));

        $this->assertTrue($session->refresh()->logged_out_at->equalTo($loggedOutAt));
    }
}
