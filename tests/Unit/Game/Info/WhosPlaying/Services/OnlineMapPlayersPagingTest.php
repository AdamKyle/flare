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

class OnlineMapPlayersPagingTest extends TestCase
{
    use CreateGameMap, CreateUserLoginDuration, RefreshDatabase;

    private ?OnlineMapPlayersQuery $query = null;

    private ?GameMap $surface = null;

    private ?Character $viewer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60]);

        $this->query = resolve(OnlineMapPlayersQuery::class);
        $this->surface = $this->createGameMap(['default' => true]);
        $this->viewer = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();

        $first = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Carla'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $second = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bella'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $third = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Aaron'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $first->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $second->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $third->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->query = null;
        $this->surface = null;
        $this->viewer = null;
    }

    public function test_lists_only_the_remainder_on_the_last_page(): void
    {
        $page = $this->query->players($this->surface->id, $this->viewer->id, null, 2, 2);

        $this->assertSame(['Carla'], array_column($page->players, 'name'));
    }

    public function test_limits_the_first_page_to_the_requested_page_size(): void
    {
        $page = $this->query->players($this->surface->id, $this->viewer->id, null, 1, 1);

        $this->assertSame(['Aaron'], array_column($page->players, 'name'));
    }

    public function test_reports_the_total_of_every_player_regardless_of_the_page(): void
    {
        $page = $this->query->players($this->surface->id, $this->viewer->id, null, 1, 2);

        $this->assertSame(3, $page->total);
    }

    public function test_lists_ten_players_when_no_page_size_is_given(): void
    {
        $fourth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Hannah'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $fifth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Irene'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $sixth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Jasper'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $seventh = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kevin'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $eighth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Linda'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $ninth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Marcus'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $tenth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Nadia'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $eleventh = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Oscar'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $fourth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $fifth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $sixth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $seventh->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $eighth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $ninth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $tenth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $eleventh->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertCount(10, $page->players);
    }

    public function test_lists_no_players_on_a_page_past_the_end(): void
    {
        $page = $this->query->players($this->surface->id, $this->viewer->id, null, 3, 2);

        $this->assertSame([], $page->players);
    }
}
