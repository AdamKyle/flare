<?php

namespace Tests\Feature\Http\RateLimits;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class CharacterAreaRateLimitsTest extends TestCase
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

    public function test_refuses_the_inventory_routes_once_the_players_inventory_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('inventory'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/inventory');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_inventory_request_in_a_minute(): void
    {
        RateLimiter::increment('inventory'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/inventory');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('inventory'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_character_timeout_route_once_the_players_character_sheet_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('character-sheet'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/character-timeout');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_character_sheet_request_in_a_minute(): void
    {
        RateLimiter::increment('character-sheet'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/character-timeout');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('character-sheet'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_character_sheet_routes_once_the_players_character_sheet_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('character-sheet'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character-sheet/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_character_sheet_fetch_request_in_a_minute(): void
    {
        RateLimiter::increment('character-sheet'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character-sheet/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('character-sheet'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_shop_viewing_routes_once_the_players_shop_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('shop'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/visit-shop');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_shop_request_in_a_minute(): void
    {
        RateLimiter::increment('shop'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/visit-shop');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('shop'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_shop_buying_routes_once_the_players_shop_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('shop'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/shop/buy/item/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_shop_buying_request_in_a_minute(): void
    {
        RateLimiter::increment('shop'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/shop/buy/item/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('shop'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_gem_comparison_route_once_the_players_gems_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('gems'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/gem-comparison/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_gems_request_in_a_minute(): void
    {
        RateLimiter::increment('gems'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/gem-comparison/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('gems'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_socketed_gems_route_once_the_players_gems_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('gems'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/socketed-gems/'.$this->character->id.'/1');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_socketed_gems_request_in_a_minute(): void
    {
        RateLimiter::increment('gems'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/socketed-gems/'.$this->character->id.'/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('gems'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_specialty_shop_routes_once_the_players_specialty_shop_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('specialty-shop'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/specialty-shop/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_specialty_shop_request_in_a_minute(): void
    {
        RateLimiter::increment('specialty-shop'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/specialty-shop/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('specialty-shop'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_class_rank_routes_once_the_players_class_ranks_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('class-ranks'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/class-ranks/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_class_ranks_request_in_a_minute(): void
    {
        RateLimiter::increment('class-ranks'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/class-ranks/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('class-ranks'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_passive_skill_api_routes_once_the_players_passive_skills_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('passive-skills'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/kingdom-passives/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_passive_skills_request_in_a_minute(): void
    {
        RateLimiter::increment('passive-skills'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/kingdom-passives/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('passive-skills'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_passive_skill_pages_once_the_players_passive_skills_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('passive-skills'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->get('/view/passive/1/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_passive_skill_page_request_in_a_minute(): void
    {
        RateLimiter::increment('passive-skills'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->get('/view/passive/1/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('passive-skills'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_faction_loyalty_routes_once_the_players_faction_loyalty_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('faction-loyalty'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/faction-loyalty/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_faction_loyalty_request_in_a_minute(): void
    {
        RateLimiter::increment('faction-loyalty'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/faction-loyalty/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('faction-loyalty'.sha1($this->character->user->id)));
    }

    public function test_refuses_reincarnation_once_the_players_reincarnate_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('reincarnate'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/character/reincarnate/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_reincarnate_request_in_a_minute(): void
    {
        RateLimiter::increment('reincarnate'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/character/reincarnate/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('reincarnate'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_gambler_routes_once_the_players_gambler_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('gambler'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/gambler');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_gambler_request_in_a_minute(): void
    {
        RateLimiter::increment('gambler'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/gambler');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('gambler'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_seer_camp_routes_once_the_players_seer_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('seer'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/visit-seer-camp/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_seer_request_in_a_minute(): void
    {
        RateLimiter::increment('seer'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/visit-seer-camp/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('seer'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_queen_of_hearts_routes_once_the_players_queen_of_hearts_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('queen-of-hearts'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/inventory/uniques');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_queen_of_hearts_request_in_a_minute(): void
    {
        RateLimiter::increment('queen-of-hearts'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/inventory/uniques');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('queen-of-hearts'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_labyrinth_oracle_routes_once_the_players_labyrinth_oracle_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('labyrinth-oracle'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/labyrinth-oracle');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_labyrinth_oracle_request_in_a_minute(): void
    {
        RateLimiter::increment('labyrinth-oracle'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/labyrinth-oracle');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('labyrinth-oracle'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_work_bench_routes_once_the_players_work_bench_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('work-bench'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/inventory/smiths-workbench');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_work_bench_request_in_a_minute(): void
    {
        RateLimiter::increment('work-bench'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/'.$this->character->id.'/inventory/smiths-workbench');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('work-bench'.sha1($this->character->user->id)));
    }
}
