<?php

namespace Tests\Feature\Http\RateLimits;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class PageAreaRateLimitsTest extends TestCase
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

    public function test_refuses_the_tops_page_once_the_players_game_pages_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('game-pages'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->get('/game/tops');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_tops_page_request_in_a_minute(): void
    {
        RateLimiter::increment('game-pages'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->get('/game/tops');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('game-pages'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_game_page_once_the_players_game_pages_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('game-pages'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->get('/game');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_game_page_request_in_a_minute(): void
    {
        RateLimiter::increment('game-pages'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->get('/game');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('game-pages'.sha1($this->character->user->id)));
    }

    public function test_refuses_completed_quests_once_the_players_completed_quests_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('completed-quests'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->get('/game/completed-quests/'.$this->character->user->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_completed_quests_request_in_a_minute(): void
    {
        RateLimiter::increment('completed-quests'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->get('/game/completed-quests/'.$this->character->user->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('completed-quests'.sha1($this->character->user->id)));
    }

    public function test_refuses_completed_guide_quests_once_the_players_completed_guide_quests_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('completed-guide-quests'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->get('/game/completed-guide-quests/'.$this->character->user->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_completed_guide_quests_request_in_a_minute(): void
    {
        RateLimiter::increment('completed-guide-quests'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->get('/game/completed-guide-quests/'.$this->character->user->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('completed-guide-quests'.sha1($this->character->user->id)));
    }
}
