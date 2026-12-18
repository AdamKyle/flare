<?php

namespace Tests\Feature\Http\RateLimits;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class KingdomAreaRateLimitsTest extends TestCase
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

    public function test_refuses_kingdom_renaming_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/1/rename');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_kingdom_renaming_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdom/1/rename');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_the_player_kingdoms_list_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/player-kingdoms/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_player_kingdoms_list_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/player-kingdoms/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_kingdom_character_info_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdom/1/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_kingdom_character_info_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdom/1/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_settling_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/'.$this->character->id.'/settle');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_settle_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/'.$this->character->id.'/settle');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_npc_kingdom_purchases_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/'.$this->character->id.'/purchase-npc-kingdom');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_npc_kingdom_purchase_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/'.$this->character->id.'/purchase-npc-kingdom');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_building_upgrade_cancelling_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/building-upgrade/cancel');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_building_upgrade_cancel_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/building-upgrade/cancel');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_unit_recruitment_cancelling_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/recruit-units/cancel');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_unit_recruitment_cancel_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/kingdoms/recruit-units/cancel');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_reinforcement_calls_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdoms/units/'.$this->character->id.'/1/call-reinforcements');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_reinforcement_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdoms/units/'.$this->character->id.'/1/call-reinforcements');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_fetching_kingdom_attack_data_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/fetch-attacking-data/1/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_kingdom_attack_data_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/fetch-attacking-data/1/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_building_expansion_details_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdom/building-expansion/details/1/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_building_expansion_details_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdom/building-expansion/details/1/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_resource_transfers_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdoms/1/'.$this->character->id.'/resource-transfer-request');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_resource_transfer_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdoms/1/'.$this->character->id.'/resource-transfer-request');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }

    public function test_refuses_capital_city_kingdom_queues_once_the_players_kingdoms_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdom/queues/1/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_capital_city_kingdom_queues_request_in_a_minute(): void
    {
        RateLimiter::increment('kingdoms'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/kingdom/queues/1/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('kingdoms'.sha1($this->character->user->id)));
    }
}
