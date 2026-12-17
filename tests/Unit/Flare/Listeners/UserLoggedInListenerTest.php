<?php

namespace Tests\Unit\Flare\Listeners;

use App\Admin\Events\AdminStatisticsDashboardUpdated;
use App\Flare\Events\UpdateSiteStatisticsChart;
use App\Flare\Listeners\UserLoggedInListener;
use App\Flare\Models\UserLoginDuration;
use App\Flare\Models\UserSiteAccessStatistics;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateRole;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserSiteAccessStatistics;

class UserLoggedInListenerTest extends TestCase
{
    use CreateRole, CreateUser, CreateUserSiteAccessStatistics, RefreshDatabase;

    public function test_first_login_record_broadcasts_the_site_statistics_chart_when_an_admin_exists(): void
    {
        $this->createAdminRole();
        $admin = $this->createUser();
        $admin->assignRole('Admin');
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $this->assertSame(1, UserSiteAccessStatistics::count());
        Event::assertDispatched(UpdateSiteStatisticsChart::class);
    }

    public function test_first_login_record_does_not_broadcast_the_chart_when_no_admin_exists(): void
    {
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $this->assertSame(1, UserSiteAccessStatistics::count());
        Event::assertNotDispatched(UpdateSiteStatisticsChart::class);
    }

    public function test_same_day_with_an_already_recorded_user_id_does_not_create_a_new_record(): void
    {
        $user = $this->createUser();
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => ['1.1.1.1'], 'invalid_user_ids' => [$user->id]]);

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $this->assertSame(1, UserSiteAccessStatistics::count());
    }

    public function test_same_day_with_a_new_user_id_broadcasts_the_chart_when_an_admin_exists(): void
    {
        $this->createAdminRole();
        $admin = $this->createUser();
        $admin->assignRole('Admin');

        $otherUser = $this->createUser();
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => ['1.1.1.1'], 'invalid_user_ids' => [$otherUser->id]]);
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        Event::assertDispatched(UpdateSiteStatisticsChart::class);
    }

    public function test_will_be_deleted_is_cleared_when_the_user_has_a_character_with_an_inventory(): void
    {
        $character = (new CharacterFactory())->createBaseCharacter()->getCharacter();
        $user = $character->user;
        $user->update(['will_be_deleted' => true]);

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $this->assertFalse($user->fresh()->will_be_deleted);
    }

    public function test_first_login_record_starts_the_counts_with_the_user(): void
    {
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $record = UserSiteAccessStatistics::first();

        $this->assertSame(1, $record->amount_signed_in);
        $this->assertSame(0, $record->amount_registered);
        $this->assertSame([$user->ip_address], $record->invalid_ips);
        $this->assertSame([$user->id], $record->invalid_user_ids);
    }

    public function test_new_day_record_restarts_the_counts_with_the_user(): void
    {
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => ['1.1.1.1'], 'invalid_user_ids' => [99], 'created_at' => now()->subDays(2)]);
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $record = UserSiteAccessStatistics::where('amount_signed_in', 1)->first();

        $this->assertSame(2, UserSiteAccessStatistics::count());
        $this->assertSame(0, $record->amount_registered);
        $this->assertSame([$user->ip_address], $record->invalid_ips);
        $this->assertSame([$user->id], $record->invalid_user_ids);
    }

    public function test_same_day_with_a_new_user_id_carries_the_counts_and_appends_the_user(): void
    {
        $otherUser = $this->createUser();
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => ['1.1.1.1'], 'invalid_user_ids' => [$otherUser->id]]);
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $record = UserSiteAccessStatistics::where('amount_signed_in', 4)->first();

        $this->assertSame(2, UserSiteAccessStatistics::count());
        $this->assertSame(1, $record->amount_registered);
        $this->assertSame(['1.1.1.1', $user->ip_address], $record->invalid_ips);
        $this->assertSame([$otherUser->id, $user->id], $record->invalid_user_ids);
    }

    public function test_same_day_with_null_invalid_user_ids_starts_the_lists_with_the_user(): void
    {
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => ['1.1.1.1'], 'invalid_user_ids' => null]);
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $record = UserSiteAccessStatistics::where('amount_signed_in', 4)->first();

        $this->assertSame(2, UserSiteAccessStatistics::count());
        $this->assertSame(1, $record->amount_registered);
        $this->assertSame([$user->ip_address], $record->invalid_ips);
        $this->assertSame([$user->id], $record->invalid_user_ids);
    }

    public function test_first_login_record_broadcasts_the_admin_dashboard_update_once(): void
    {
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        Event::assertDispatchedTimes(AdminStatisticsDashboardUpdated::class, 1);
    }

    public function test_same_day_with_an_already_recorded_user_id_still_broadcasts_the_whos_playing_update(): void
    {
        $user = $this->createUser();
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => ['1.1.1.1'], 'invalid_user_ids' => [$user->id]]);

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        Event::assertDispatchedTimes(WhosPlayingStatisticsUpdated::class, 1);
    }

    public function test_same_day_with_null_invalid_ips_starts_the_ip_list_with_the_user(): void
    {
        $otherUser = $this->createUser();
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 3, 'amount_registered' => 1, 'invalid_ips' => null, 'invalid_user_ids' => [$otherUser->id]]);
        $user = $this->createUser();

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $record = UserSiteAccessStatistics::where('amount_signed_in', 4)->first();

        $this->assertSame([$user->ip_address], $record->invalid_ips);
    }

    public function test_the_login_session_exists_when_a_login_is_announced(): void
    {
        $user = $this->createUser();
        $sessionExisted = false;

        Event::listen(WhosPlayingStatisticsUpdated::class, function () use ($user, &$sessionExisted): void {
            $sessionExisted = UserLoginDuration::where('user_id', $user->id)->exists();
        });

        event(new Login('web', $user, false));

        $this->assertTrue($sessionExisted);
    }

    public function test_will_be_deleted_is_kept_when_the_user_has_no_character(): void
    {
        $user = $this->createUser(['will_be_deleted' => true]);

        Event::fake([AdminStatisticsDashboardUpdated::class, WhosPlayingStatisticsUpdated::class, UpdateSiteStatisticsChart::class]);

        (new UserLoggedInListener())->handle(new Login('web', $user, false));

        $this->assertTrue($user->fresh()->will_be_deleted);
    }
}
