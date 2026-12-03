<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GameMap;
use App\Game\Info\WhosPlaying\Contracts\OnlineMapPlayersQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateUserLoginDuration;

class OnlineMapPlayersOrderTest extends TestCase
{
    use CreateGameMap, CreateUserLoginDuration, RefreshDatabase;

    private ?OnlineMapPlayersQuery $query = null;

    private ?GameMap $surface = null;

    private ?Character $viewer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60, 'whos_playing.idle_after_minutes' => 30]);

        $this->query = resolve(OnlineMapPlayersQuery::class);
        $this->surface = $this->createGameMap(['default' => true]);
        $this->viewer = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->query = null;
        $this->surface = null;
        $this->viewer = null;
    }

    public function test_lists_an_online_player_before_an_idle_player_of_a_higher_level(): void
    {
        $idle = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Amy', 'level' => 50])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $active = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Zed', 'level' => 5])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $idle->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $active->user_id,
            'logged_in_at' => '2026-01-01 10:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(['Zed', 'Amy'], array_column($page->players, 'name'));
    }

    public function test_lists_a_higher_level_player_before_a_lower_level_player_with_the_same_presence(): void
    {
        $lower = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Amy', 'level' => 10])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $higher = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Zed', 'level' => 20])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $lower->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $higher->user_id,
            'logged_in_at' => '2026-01-01 10:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(['Zed', 'Amy'], array_column($page->players, 'name'));
    }

    public function test_lists_players_of_the_same_presence_and_level_by_name(): void
    {
        $zed = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Zed', 'level' => 10])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $amy = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Amy', 'level' => 10])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $zed->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $amy->user_id,
            'logged_in_at' => '2026-01-01 10:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(['Amy', 'Zed'], array_column($page->players, 'name'));
    }

    public function test_orders_by_level_when_the_older_activity_is_within_a_longer_configured_idle_threshold(): void
    {
        config(['whos_playing.idle_after_minutes' => 90]);
        $lowerLevel = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Zed', 'level' => 5])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $higherLevel = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Amy', 'level' => 50])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $lowerLevel->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $higherLevel->user_id,
            'logged_in_at' => '2026-01-01 10:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(['Amy', 'Zed'], array_column($page->players, 'name'));
    }

    public function test_orders_a_player_whose_last_activity_is_exactly_the_idle_threshold_old_with_the_active_players(): void
    {
        $active = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Zed', 'level' => 5])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $atThreshold = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Amy', 'level' => 50])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $active->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $atThreshold->user_id,
            'logged_in_at' => '2026-01-01 10:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:30:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(['Amy', 'Zed'], array_column($page->players, 'name'));
    }
}
