<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Game\Info\WhosPlaying\Contracts\OnlineCharacterIdsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class OnlineCharacterIdsQueryTest extends TestCase
{
    use CreateUser, CreateUserLoginDuration, RefreshDatabase;

    private ?OnlineCharacterIdsQuery $query = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60]);

        $this->query = resolve(OnlineCharacterIdsQuery::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->query = null;
    }

    public function test_lists_the_id_of_a_character_with_an_open_session_and_a_fresh_heartbeat(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $this->assertSame([$character->id], $this->query->characterIds());
    }

    public function test_keeps_a_character_whose_heartbeat_is_exactly_one_session_lifetime_old(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 10:00:00',
        ]);

        $this->assertSame([$character->id], $this->query->characterIds());
    }

    public function test_leaves_out_a_character_whose_heartbeat_is_one_second_older_than_the_session_lifetime(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 10:59:59',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $this->assertSame([], $this->query->characterIds());
    }

    public function test_leaves_out_a_character_whose_heartbeat_is_older_than_a_shorter_session_lifetime(): void
    {
        config(['session.lifetime' => 30]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:15:00',
            'last_activity' => '2026-01-01 11:15:00',
        ]);

        $this->assertSame([], $this->query->characterIds());
    }

    public function test_lists_every_online_character(): void
    {
        $first = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $second = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $first->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $second->user_id,
            'logged_in_at' => '2026-01-01 11:10:00',
            'last_heart_beat' => '2026-01-01 11:50:00',
            'last_activity' => '2026-01-01 11:50:00',
        ]);

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $this->query->characterIds());
    }

    public function test_leaves_out_a_character_whose_session_is_closed(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'logged_out_at' => '2026-01-01 11:50:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
            'duration_in_seconds' => 3000,
        ]);

        $this->assertSame([], $this->query->characterIds());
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

        $this->assertSame([], $this->query->characterIds());
    }

    public function test_lists_a_character_with_two_open_sessions_once(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:30:00',
            'last_heart_beat' => '2026-01-01 11:50:00',
            'last_activity' => '2026-01-01 11:50:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $this->assertSame([$character->id], $this->query->characterIds());
    }
}
