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

class OnlineMapPlayersSearchTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->query = null;
        $this->surface = null;
        $this->viewer = null;
    }

    public function test_lists_only_players_whose_name_contains_the_search_text_ignoring_case(): void
    {
        $match = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kaylan'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bromwell'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $match->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id, 'AYLA');

        $this->assertSame(['Kaylan'], array_column($page->players, 'name'));
    }

    public function test_counts_only_the_players_that_match_the_search_text(): void
    {
        $match = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kaylan'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bromwell'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $match->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id, 'ayl');

        $this->assertSame(1, $page->total);
    }

    public function test_does_not_treat_a_percent_sign_in_the_search_text_as_a_wildcard(): void
    {
        $player = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kaylan'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bromwell'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $player->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id, '%');

        $this->assertSame([], $page->players);
    }

    public function test_does_not_treat_an_underscore_in_the_search_text_as_a_wildcard(): void
    {
        $wildcardMatch = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Aylan'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bromwell'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $wildcardMatch->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id, 'y_a');

        $this->assertSame([], $page->players);
    }

    public function test_treats_a_backslash_in_the_search_text_as_a_literal_character(): void
    {
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kaylan'])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id, '\\ay');

        $this->assertSame([], $page->players);
    }

    public function test_does_not_match_the_search_text_against_the_player_level(): void
    {
        $match = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kaylan50', 'level' => 5])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bromwell', 'level' => 50])->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $match->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id, '50');

        $this->assertSame(['Kaylan50'], array_column($page->players, 'name'));
    }
}
