<?php

namespace Tests\Feature\Admin;

use App\Flare\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateRole;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;
use Tests\Traits\CreateUserSiteAccessStatistics;

class StatisticsDashboardDataTest extends TestCase
{
    use CreateRole, CreateUser, CreateUserLoginDuration, CreateUserSiteAccessStatistics, RefreshDatabase;

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');

        $this->admin = $this->createAdmin($this->createAdminRole());
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->admin = null;
    }

    public function test_reports_the_character_averages_as_numbers_and_the_leaders_with_their_gold_and_level(): void
    {
        $richest = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['level' => 7, 'gold' => 150])->getCharacter();
        $highest = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['level' => 8, 'gold' => 101])->getCharacter();

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()
            ->assertJsonPath('summary.average_character_level', 7.5)
            ->assertJsonPath('summary.average_character_gold', 125.5)
            ->assertJsonPath('summary.richest_character', ['id' => $richest->id, 'name' => $richest->name, 'gold' => 150])
            ->assertJsonPath('summary.highest_level_character', ['id' => $highest->id, 'name' => $highest->name, 'level' => 8]);
    }

    public function test_reports_zero_averages_and_no_leaders_when_there_are_no_characters(): void
    {
        $response = $this->withoutDeprecationHandling()->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()
            ->assertJsonPath('summary.average_character_level', 0)
            ->assertJsonPath('summary.average_character_gold', 0)
            ->assertJsonPath('summary.richest_character', null)
            ->assertJsonPath('summary.highest_level_character', null);
    }

    public function test_charts_the_registrations_of_a_day_as_a_number(): void
    {
        $this->createUser();

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()->assertJsonPath('registration_chart.points', [['label' => '2026-01-01', 'value' => 2]]);
    }

    public function test_charts_the_largest_sign_in_count_of_a_day_as_a_number(): void
    {
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 5]);
        $this->createUserSiteAccessStatistics(['amount_signed_in' => 9]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()->assertJsonPath('login_chart.points', [['label' => '2026-01-01', 'value' => 9]]);
    }

    public function test_charts_the_distinct_users_who_logged_in_each_hour_of_today_as_numbers(): void
    {
        $user = $this->createUser();
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => '2026-01-01 11:10:00', 'last_heart_beat' => '2026-01-01 11:10:00', 'last_activity' => '2026-01-01 11:10:00']);
        $this->createUserLoginDuration(['user_id' => $user->id, 'logged_in_at' => '2026-01-01 11:40:00', 'last_heart_beat' => '2026-01-01 11:40:00', 'last_activity' => '2026-01-01 11:40:00']);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()
            ->assertJsonCount(24, 'today_login_count_chart.points')
            ->assertJsonPath('today_login_count_chart.points.10', ['label' => '10 AM', 'value' => 0])
            ->assertJsonPath('today_login_count_chart.points.11', ['label' => '11 AM', 'value' => 1]);
    }
}
