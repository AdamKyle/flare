<?php

namespace Tests\Feature\Http\RateLimits;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class SocialAreaRateLimitsTest extends TestCase
{
    use RefreshDatabase;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_refuses_fetching_chats_once_the_players_messages_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('messages'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/last-chats');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_fetch_chats_request_in_a_minute(): void
    {
        RateLimiter::increment('messages'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/last-chats');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('messages'.sha1($this->character->user->id)));
    }

    public function test_refuses_market_access_once_the_players_market_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('market'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/market-board/access/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_market_access_request_in_a_minute(): void
    {
        RateLimiter::increment('market'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/market-board/access/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('market'.sha1($this->character->user->id)));
    }

    public function test_refuses_market_items_once_the_players_market_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('market'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/market-board/items');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_market_items_request_in_a_minute(): void
    {
        RateLimiter::increment('market'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/market-board/items');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('market'.sha1($this->character->user->id)));
    }

    public function test_a_full_shared_counter_does_not_refuse_market_access(): void
    {
        RateLimiter::increment(sha1($this->character->user->id), 60, 150);

        $response = $this->actingAs($this->character->user)->getJson('/api/market-board/access/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
    }

    public function test_refuses_fetching_quests_once_the_players_quests_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('quests'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/quests/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_fetch_quests_request_in_a_minute(): void
    {
        RateLimiter::increment('quests'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/quests/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('quests'.sha1($this->character->user->id)));
    }

    public function test_refuses_fetching_the_guide_quest_once_the_players_guide_quests_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('guide-quests'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/guide-quest/'.$this->character->user->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_fetch_guide_quest_request_in_a_minute(): void
    {
        RateLimiter::increment('guide-quests'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/guide-quest/'.$this->character->user->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('guide-quests'.sha1($this->character->user->id)));
    }

    public function test_refuses_character_tops_once_the_players_tops_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('tops'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/game/tops/characters');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_character_tops_request_in_a_minute(): void
    {
        RateLimiter::increment('tops'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/game/tops/characters');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('tops'.sha1($this->character->user->id)));
    }

    public function test_refuses_global_event_goals_once_the_players_events_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('events'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/global-event-goals/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_global_event_goals_request_in_a_minute(): void
    {
        RateLimiter::increment('events'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/global-event-goals/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('events'.sha1($this->character->user->id)));
    }

    public function test_refuses_calendar_events_once_the_players_core_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('core'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/calendar/events');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_calendar_events_request_in_a_minute(): void
    {
        RateLimiter::increment('core'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/calendar/events');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('core'.sha1($this->character->user->id)));
    }

    public function test_refuses_updating_timers_once_the_players_core_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('core'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/update-character-timers/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_update_timers_request_in_a_minute(): void
    {
        RateLimiter::increment('core'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/update-character-timers/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('core'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_heart_beat_once_the_players_core_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('core'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/game-heart-beat');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_heart_beat_in_a_minute(): void
    {
        RateLimiter::increment('core'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/game-heart-beat');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('core'.sha1($this->character->user->id)));
    }
}
