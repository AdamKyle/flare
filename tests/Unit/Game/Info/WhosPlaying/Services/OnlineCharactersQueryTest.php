<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Game\Info\WhosPlaying\Contracts\OnlineCharactersQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class OnlineCharactersQueryTest extends TestCase
{
    use CreateGameMap, CreateUser, CreateUserLoginDuration, RefreshDatabase;

    private ?OnlineCharactersQuery $query = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60]);

        $this->query = resolve(OnlineCharactersQuery::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->query = null;
    }

    public function test_lists_a_character_with_two_open_sessions_once_from_the_latest_session(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:50:00',
            'last_activity' => '2026-01-01 11:50:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $rows = $this->query->characters();

        $this->assertSame(['2026-01-01 11:30:00'], array_map(fn ($row) => $row->loggedInAt->toDateTimeString(), $rows));
    }

    public function test_describes_each_online_character(): void
    {
        $surface = $this->createGameMap(['name' => 'Surface', 'default' => true]);
        $character = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['level' => 7])->givePlayerLocation(16, 16, $surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:50:00',
        ]);

        $row = $this->query->characters()[0];

        $this->assertSame(
            [$character->user->email, $character->name, 7, 'Surface', '2026-01-01 11:00:00', '2026-01-01 11:50:00', '2026-01-01 11:55:00'],
            [$row->email, $row->characterName, $row->level, $row->map, $row->loggedInAt->toDateTimeString(), $row->lastActivity->toDateTimeString(), $row->lastHeartBeat->toDateTimeString()],
        );
    }

    public function test_lists_the_character_who_logged_in_most_recently_first(): void
    {
        $aaron = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Aaron'])->givePlayerLocation()->getCharacter();
        $bella = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bella'])->givePlayerLocation()->getCharacter();
        $cora = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Cora'])->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $aaron->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $bella->user_id,
            'logged_in_at' => '2026-01-01 11:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $cora->user_id,
            'logged_in_at' => '2026-01-01 11:15:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $rows = $this->query->characters();

        $this->assertSame(['Bella', 'Cora', 'Aaron'], array_column($rows, 'characterName'));
    }

    public function test_lists_characters_who_logged_in_at_the_same_time_with_the_newest_session_first(): void
    {
        $aaron = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Aaron'])->givePlayerLocation()->getCharacter();
        $bella = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bella'])->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $aaron->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $bella->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $rows = $this->query->characters();

        $this->assertSame(['Bella', 'Aaron'], array_column($rows, 'characterName'));
    }

    public function test_leaves_out_a_character_whose_heartbeat_is_older_than_the_session_lifetime(): void
    {
        config(['session.lifetime' => 30]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:29:00',
            'last_activity' => '2026-01-01 11:29:00',
        ]);

        $rows = $this->query->characters();

        $this->assertSame([], $rows);
    }

    public function test_lists_a_character_whose_heartbeat_is_exactly_the_session_lifetime_old(): void
    {
        config(['session.lifetime' => 31]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:29:00',
            'last_activity' => '2026-01-01 11:29:00',
        ]);

        $rows = $this->query->characters();

        $this->assertCount(1, $rows);
    }

    public function test_leaves_out_a_character_whose_session_is_logged_out(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'logged_out_at' => '2026-01-01 11:55:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
            'duration_in_seconds' => 3300,
        ]);

        $rows = $this->query->characters();

        $this->assertSame([], $rows);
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

        $rows = $this->query->characters();

        $this->assertSame([], $rows);
    }
}
