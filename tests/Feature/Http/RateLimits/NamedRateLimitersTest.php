<?php

namespace Tests\Feature\Http\RateLimits;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class NamedRateLimitersTest extends TestCase
{
    use RefreshDatabase;

    private ?CharacterFactory $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_a_second_player_at_the_same_address_can_chat_after_the_first_used_up_the_chat_limit(): void
    {
        $character = $this->character->getCharacter();
        $firstCharacter = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        RateLimiter::increment(md5('chat'.'127.0.0.1'), 60, 25);
        RateLimiter::increment(md5('chat'.$firstCharacter->user->id), 60, 25);

        $response = $this->actingAs($character->user)->postJson('/api/public-message');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(1, RateLimiter::attempts(md5('chat'.$character->user->id)));
    }

    public function test_a_player_is_refused_chat_once_their_own_chat_count_is_used_up(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('chat'.$character->user->id), 60, 25);

        $response = $this->actingAs($character->user)->postJson('/api/public-message');

        $response->assertStatus(429);
    }

    public function test_a_player_may_send_their_twenty_fifth_chat_message_in_a_minute(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('chat'.$character->user->id), 60, 24);

        $response = $this->actingAs($character->user)->postJson('/api/public-message');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts(md5('chat'.$character->user->id)));
    }

    public function test_a_second_player_at_the_same_address_can_fight_after_the_first_used_up_the_fighting_limit(): void
    {
        $character = $this->character->getCharacter();
        $firstCharacter = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        RateLimiter::increment(md5('fighting'.'127.0.0.1'), 60, 100);
        RateLimiter::increment(md5('fighting'.$firstCharacter->user->id), 60, 100);

        $response = $this->actingAs($character->user)->getJson('/api/setup-monster-fight/'.$character->id.'/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(1, RateLimiter::attempts(md5('fighting'.$character->user->id)));
    }

    public function test_a_player_is_refused_fights_once_their_own_fighting_count_is_used_up(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('fighting'.$character->user->id), 60, 100);

        $response = $this->actingAs($character->user)->getJson('/api/setup-monster-fight/'.$character->id.'/1');

        $response->assertStatus(429);
    }

    public function test_a_player_may_start_their_hundredth_fight_in_a_minute(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('fighting'.$character->user->id), 60, 99);

        $response = $this->actingAs($character->user)->getJson('/api/setup-monster-fight/'.$character->id.'/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts(md5('fighting'.$character->user->id)));
    }

    public function test_a_second_player_at_the_same_address_can_craft_after_the_first_used_up_the_crafting_limit(): void
    {
        $character = $this->character->getCharacter();
        $firstCharacter = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        RateLimiter::increment(md5('crafting'.'127.0.0.1'), 60, 100);
        RateLimiter::increment(md5('crafting'.$firstCharacter->user->id), 60, 100);

        $response = $this->actingAs($character->user)->postJson('/api/craft/'.$character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(1, RateLimiter::attempts(md5('crafting'.$character->user->id)));
    }

    public function test_a_player_is_refused_crafting_once_their_own_crafting_count_is_used_up(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('crafting'.$character->user->id), 60, 100);

        $response = $this->actingAs($character->user)->postJson('/api/craft/'.$character->id);

        $response->assertStatus(429);
    }

    public function test_a_player_may_craft_for_the_hundredth_time_in_a_minute(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('crafting'.$character->user->id), 60, 99);

        $response = $this->actingAs($character->user)->postJson('/api/craft/'.$character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts(md5('crafting'.$character->user->id)));
    }

    public function test_a_second_player_at_the_same_address_can_enchant_after_the_first_used_up_the_enchanting_limit(): void
    {
        $character = $this->character->getCharacter();
        $firstCharacter = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        RateLimiter::increment(md5('enchanting'.'127.0.0.1'), 60, 100);
        RateLimiter::increment(md5('enchanting'.$firstCharacter->user->id), 60, 100);

        $response = $this->actingAs($character->user)->postJson('/api/enchant/'.$character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(1, RateLimiter::attempts(md5('enchanting'.$character->user->id)));
    }

    public function test_a_player_is_refused_enchanting_once_their_own_enchanting_count_is_used_up(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('enchanting'.$character->user->id), 60, 100);

        $response = $this->actingAs($character->user)->postJson('/api/enchant/'.$character->id);

        $response->assertStatus(429);
    }

    public function test_a_player_may_enchant_for_the_hundredth_time_in_a_minute(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('enchanting'.$character->user->id), 60, 99);

        $response = $this->actingAs($character->user)->postJson('/api/enchant/'.$character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts(md5('enchanting'.$character->user->id)));
    }

    public function test_a_second_player_at_the_same_address_can_move_after_the_first_used_up_the_moving_limit(): void
    {
        $character = $this->character->getCharacter();
        $firstCharacter = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        RateLimiter::increment(md5('moving'.'127.0.0.1'), 60, 100);
        RateLimiter::increment(md5('moving'.$firstCharacter->user->id), 60, 100);

        $response = $this->actingAs($character->user)->postJson('/api/move/'.$character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(1, RateLimiter::attempts(md5('moving'.$character->user->id)));
    }

    public function test_a_player_is_refused_moves_once_their_own_moving_count_is_used_up(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('moving'.$character->user->id), 60, 100);

        $response = $this->actingAs($character->user)->postJson('/api/move/'.$character->id);

        $response->assertStatus(429);
    }

    public function test_a_player_may_make_their_hundredth_move_in_a_minute(): void
    {
        $character = $this->character->getCharacter();
        RateLimiter::increment(md5('moving'.$character->user->id), 60, 99);

        $response = $this->actingAs($character->user)->postJson('/api/move/'.$character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts(md5('moving'.$character->user->id)));
    }
}
