<?php

namespace Tests\Feature\Http\RateLimits;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class WorldAreaRateLimitsTest extends TestCase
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

    public function test_refuses_deleting_kingdom_logs_once_the_players_kingdom_logs_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('kingdom-logs'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/delete-all-logs/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_delete_all_kingdom_logs_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdom-logs'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/delete-all-logs/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('kingdom-logs'.sha1($this->character->user->id)));
    }

    public function test_refuses_mass_embezzling_once_the_players_kingdom_treasury_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('kingdom-treasury'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/mass-embezzle/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_mass_embezzle_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdom-treasury'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/mass-embezzle/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('kingdom-treasury'.sha1($this->character->user->id)));
    }

    public function test_refuses_buying_gold_bars_once_the_players_kingdom_gold_bars_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('kingdom-gold-bars'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/purchase-gold-bars/1');

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_gold_bar_purchase_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdom-gold-bars'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/purchase-gold-bars/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('kingdom-gold-bars'.sha1($this->character->user->id)));
    }

    public function test_refuses_smelting_iron_once_the_players_kingdom_steel_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('kingdom-steel'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/smelt-iron/1');

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_iron_smelting_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdom-steel'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/smelt-iron/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('kingdom-steel'.sha1($this->character->user->id)));
    }

    public function test_refuses_capital_city_gold_bar_deposits_once_the_players_capital_gold_bars_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('kingdom-capital-gold-bars'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/capital-city/deposit-gold-bars/'.$this->character->id.'/1');

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_capital_city_gold_bar_deposit_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdom-capital-gold-bars'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/capital-city/deposit-gold-bars/'.$this->character->id.'/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('kingdom-capital-gold-bars'.sha1($this->character->user->id)));
    }

    public function test_allows_capital_city_gold_bar_withdrawals_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/capital-city/withdraw-gold-bars/'.$this->character->id.'/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(1, RateLimiter::attempts('kingdom-capital-gold-bars'.sha1($this->character->user->id)));
    }

    public function test_refuses_map_information_once_the_players_maps_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('maps'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/map/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_map_information_request_in_a_minute(): void
    {
        RateLimiter::increment('maps'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/map/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('maps'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_monster_list_once_the_players_monsters_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('monsters'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/monster-list/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_monster_list_request_in_a_minute(): void
    {
        RateLimiter::increment('monsters'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/monster-list/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('monsters'.sha1($this->character->user->id)));
    }

    public function test_refuses_npc_details_once_the_players_npcs_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('npcs'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/npc-details/1');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_npc_details_request_in_a_minute(): void
    {
        RateLimiter::increment('npcs'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/npc-details/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('npcs'.sha1($this->character->user->id)));
    }
}
