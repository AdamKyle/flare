<?php

namespace Tests\Feature\Admin;

use App\Flare\Models\Character;
use App\Flare\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateRole;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class AdminStatisticsDashboardServiceTest extends TestCase
{
    use CreateRole, CreateUser, CreateUserLoginDuration, RefreshDatabase;

    private ?Character $character = null;

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->admin = $this->createAdmin($this->createAdminRole());
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
        $this->admin = null;
    }

    public function test_omits_an_online_character_whose_heartbeat_is_older_than_a_session_lifetime_shorter_than_thirty_minutes(): void
    {
        config(['session.lifetime' => 10]);
        $this->createUserLoginDuration([
            'user_id' => $this->character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:40:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()->assertJsonCount(0, 'online_characters');
    }

    public function test_lists_an_online_character_whose_heartbeat_is_older_than_an_hour_when_the_session_lifetime_is_longer(): void
    {
        config(['session.lifetime' => 120]);
        $this->createUserLoginDuration([
            'user_id' => $this->character->user_id,
            'logged_in_at' => '2026-01-01 09:00:00',
            'last_heart_beat' => '2026-01-01 10:20:00',
            'last_activity' => '2026-01-01 10:20:00',
        ]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()->assertJsonPath('online_characters.*.character_name', [$this->character->name]);
    }

    public function test_lists_an_online_character_with_two_open_sessions_once_from_the_latest_session(): void
    {
        config(['session.lifetime' => 60]);
        $this->createUserLoginDuration([
            'user_id' => $this->character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:50:00',
            'last_activity' => '2026-01-01 11:50:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $this->character->user_id,
            'logged_in_at' => '2026-01-01 11:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/statistics/dashboard-data');

        $response->assertOk()->assertJsonPath('online_characters', [[
            'character_name' => $this->character->name,
            'user_name' => $this->character->user->email,
            'level' => $this->character->level,
            'map' => $this->character->map->gameMap->name,
            'logged_in_at' => Carbon::parse('2026-01-01 11:30:00')->toIso8601String(),
            'last_activity' => Carbon::parse('2026-01-01 11:55:00')->toIso8601String(),
            'last_heart_beat' => Carbon::parse('2026-01-01 11:55:00')->toIso8601String(),
        ]]);
    }
}
