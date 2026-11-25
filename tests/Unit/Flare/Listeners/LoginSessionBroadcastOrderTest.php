<?php

namespace Tests\Unit\Flare\Listeners;

use App\Admin\Events\AdminStatisticsDashboardUpdated;
use App\Flare\Events\UpdateSiteStatisticsChart;
use App\Flare\Models\UserLoginDuration;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Tests\Traits\CreateUser;

class LoginSessionBroadcastOrderTest extends TestCase
{
    use CreateUser, RefreshDatabase;

    public function test_the_login_session_exists_when_a_login_is_announced(): void
    {
        $user = $this->createUser();
        $sessionExisted = false;

        Event::fake([AdminStatisticsDashboardUpdated::class, UpdateSiteStatisticsChart::class]);
        Event::listen(WhosPlayingStatisticsUpdated::class, function () use ($user, &$sessionExisted): void {
            $sessionExisted = UserLoginDuration::where('user_id', $user->id)->exists();
        });

        event(new Login('web', $user, false));

        $this->assertTrue($sessionExisted);
    }

    public function test_the_login_session_exists_when_a_registration_is_announced(): void
    {
        $user = $this->createUser();
        $sessionExisted = false;

        Event::fake([AdminStatisticsDashboardUpdated::class, UpdateSiteStatisticsChart::class]);
        Event::listen(WhosPlayingStatisticsUpdated::class, function () use ($user, &$sessionExisted): void {
            $sessionExisted = UserLoginDuration::where('user_id', $user->id)->exists();
        });

        event(new Registered($user));

        $this->assertTrue($sessionExisted);
    }
}
