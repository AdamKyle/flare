<?php

namespace Tests\Unit\Admin\Services;

use App\Admin\Services\AdminStatisticsDashboardService;
use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUserLoginDuration;

class AdminStatisticsDashboardServiceTest extends TestCase
{
    use CreateUserLoginDuration, RefreshDatabase;

    private ?Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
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

        $onlineCharacters = (new AdminStatisticsDashboardService)->snapshot()['online_characters'];

        $this->assertSame([], $onlineCharacters);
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

        $onlineCharacters = (new AdminStatisticsDashboardService)->snapshot()['online_characters'];

        $this->assertSame([$this->character->name], array_column($onlineCharacters, 'character_name'));
    }
}
