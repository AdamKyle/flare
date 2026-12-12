<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GameMap;
use App\Game\Info\WhosPlaying\Contracts\OnlineMapPlayersQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class OnlineMapPlayersQueryTest extends TestCase
{
    use CreateGameMap, CreateUser, CreateUserLoginDuration, RefreshDatabase;

    private ?OnlineMapPlayersQuery $query = null;

    private ?GameMap $surface = null;

    private ?Character $viewer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60]);
        $this->surface = $this->createGameMap(['default' => true]);
        $this->viewer = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();

        $this->query = resolve(OnlineMapPlayersQuery::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->query = null;
        $this->surface = null;
        $this->viewer = null;
    }

    public function test_lists_the_name_level_and_position_of_another_online_player_on_the_map(): void
    {
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Ayla', 'level' => 12])->givePlayerLocation(5, 7, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(['Ayla', 12, 5, 7], [$page->players[0]->name, $page->players[0]->level, $page->players[0]->x, $page->players[0]->y]);
    }

    public function test_leaves_out_a_user_without_a_character(): void
    {
        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame([], $page->players);
        $this->assertSame(0, $page->total);
    }

    public function test_leaves_out_an_online_player_on_another_map(): void
    {
        $labyrinth = $this->createGameMap(['default' => false]);
        $elsewhere = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $labyrinth)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $elsewhere->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame([], $page->players);
        $this->assertSame(0, $page->total);
    }

    public function test_leaves_the_viewer_out_of_the_players(): void
    {
        $this->createUserLoginDuration([
            'user_id' => $this->viewer->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame([], $page->players);
    }

    public function test_leaves_the_viewer_out_of_the_total(): void
    {
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $this->viewer->user_id,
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

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(1, $page->total);
    }

    public function test_marks_a_player_idle_when_the_last_activity_is_older_than_the_configured_threshold(): void
    {
        config(['whos_playing.idle_after_minutes' => 10]);
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertTrue($page->players[0]->isIdle);
    }

    public function test_keeps_a_player_active_when_the_last_activity_is_within_the_configured_threshold(): void
    {
        config(['whos_playing.idle_after_minutes' => 30]);
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertFalse($page->players[0]->isIdle);
    }

    public function test_keeps_a_player_active_when_the_last_activity_is_exactly_the_configured_threshold_old(): void
    {
        config(['whos_playing.idle_after_minutes' => 30]);
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:30:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertFalse($page->players[0]->isIdle);
    }

    public function test_leaves_out_a_player_whose_heartbeat_is_older_than_the_session_lifetime(): void
    {
        config(['session.lifetime' => 30]);
        $offline = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $offline->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:29:00',
            'last_activity' => '2026-01-01 11:29:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame([], $page->players);
        $this->assertSame(0, $page->total);
    }

    public function test_lists_a_player_whose_heartbeat_is_exactly_the_session_lifetime_old(): void
    {
        config(['session.lifetime' => 31]);
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:29:00',
            'last_activity' => '2026-01-01 11:29:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame(1, $page->total);
    }

    public function test_leaves_out_a_player_whose_session_is_logged_out(): void
    {
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'logged_out_at' => '2026-01-01 11:55:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
            'duration_in_seconds' => 3300,
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertSame([], $page->players);
        $this->assertSame(0, $page->total);
    }

    public function test_keeps_a_player_active_when_the_idle_threshold_falls_within_the_second_of_the_last_activity(): void
    {
        $this->travelTo('2026-01-01 12:00:00.400000');
        config(['whos_playing.idle_after_minutes' => 30]);
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $other->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:30:00',
        ]);

        $page = $this->query->players($this->surface->id, $this->viewer->id);

        $this->assertFalse($page->players[0]->isIdle);
    }
}
