<?php

namespace Tests\Feature\Game\Maps\Controllers\Api;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateUserLoginDuration;

class MapPlayersControllerTest extends TestCase
{
    use CreateGameMap, CreateUserLoginDuration, RefreshDatabase;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_refuses_a_guest(): void
    {
        $response = $this->getJson('/api/map/players/'.$this->character->id);

        $response->assertUnauthorized();
    }

    public function test_refuses_a_request_for_another_character(): void
    {
        $other = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$other->id);

        $response->assertStatus(422)->assertExactJson(['error' => 'You don\'t have permission to do that.']);
    }

    public function test_rejects_more_than_fifty_players_per_page(): void
    {
        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?per_page=51');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
    }

    public function test_rejects_a_page_size_below_one(): void
    {
        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?per_page=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
    }

    public function test_rejects_a_page_below_one(): void
    {
        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?page=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('page');
    }

    public function test_accepts_an_empty_search_text(): void
    {
        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?search_text=');

        $response->assertOk();
    }

    public function test_ignores_a_game_map_id_sent_by_the_client(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60, 'whos_playing.idle_after_minutes' => 30]);

        $labyrinth = $this->createGameMap(['default' => false]);
        $elsewhere = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $labyrinth)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $elsewhere->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?game_map_id='.$labyrinth->id);

        $response->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_returns_a_page_of_players_with_the_load_more_flag_and_the_total(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60, 'whos_playing.idle_after_minutes' => 30]);

        $first = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Aaron', 'level' => 7])->givePlayerLocation(3, 4)->getCharacter();
        $second = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bella'])->givePlayerLocation()->getCharacter();
        $third = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Carlo'])->givePlayerLocation()->getCharacter();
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
            'last_activity' => '2026-01-01 11:20:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $third->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:20:00',
        ]);

        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', ['name' => 'Aaron', 'level' => 7, 'x_position' => 3, 'y_position' => 4, 'is_idle' => false])
            ->assertJsonPath('data.1', ['name' => 'Bella', 'level' => 1, 'x_position' => 16, 'y_position' => 16, 'is_idle' => true])
            ->assertJsonPath('meta.can_load_more', true)
            ->assertJsonPath('meta.pagination.total', 3)
            ->assertJsonPath('meta.pagination.links.next', url('/api/map/players/'.$this->character->id).'?per_page=2&page=2');
    }

    public function test_returns_only_the_players_whose_name_contains_the_search_text(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60, 'whos_playing.idle_after_minutes' => 30]);

        $match = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Kaylee'])->givePlayerLocation()->getCharacter();
        $other = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Boris'])->givePlayerLocation()->getCharacter();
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

        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?search_text=ayl');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kaylee')
            ->assertJsonPath('meta.pagination.current_page', 1)
            ->assertJsonPath('meta.pagination.per_page', 10);
    }

    public function test_returns_the_requested_page_and_page_size_with_the_total(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60, 'whos_playing.idle_after_minutes' => 30]);

        $first = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Aaron'])->givePlayerLocation()->getCharacter();
        $second = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Bella'])->givePlayerLocation()->getCharacter();
        $third = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Carlo'])->givePlayerLocation()->getCharacter();
        $fourth = (new CharacterFactory)->createBaseCharacter()->updateCharacter(['name' => 'Darla'])->givePlayerLocation()->getCharacter();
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
        $this->createUserLoginDuration([
            'user_id' => $fourth->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $response = $this->actingAs($this->character->user)->getJson('/api/map/players/'.$this->character->id.'?page=2&per_page=3');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 3)
            ->assertJsonPath('meta.pagination.total', 4);
    }
}
