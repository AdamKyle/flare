<?php

namespace Tests\Feature\Http\RateLimits;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class ActionAreaRateLimitsTest extends TestCase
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

    public function test_refuses_fetching_skills_once_the_players_skills_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('skills'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/skills/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_fetch_skills_request_in_a_minute(): void
    {
        RateLimiter::increment('skills'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/character/skills/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('skills'.sha1($this->character->user->id)));
    }

    public function test_refuses_disenchanting_once_the_players_disenchanting_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('disenchanting'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/disenchant/1');

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_disenchant_request_in_a_minute(): void
    {
        RateLimiter::increment('disenchanting'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/disenchant/1');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('disenchanting'.sha1($this->character->user->id)));
    }

    public function test_refuses_transmuting_once_the_players_alchemy_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('alchemy'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/transmute/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_transmute_request_in_a_minute(): void
    {
        RateLimiter::increment('alchemy'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/transmute/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('alchemy'.sha1($this->character->user->id)));
    }

    public function test_refuses_trinket_crafting_once_the_players_trinket_crafting_count_reaches_twenty_five(): void
    {
        RateLimiter::increment('trinket-crafting'.sha1($this->character->user->id), 60, 25);

        $response = $this->actingAs($this->character->user)->postJson('/api/trinket-craft/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_twenty_fifth_trinket_craft_request_in_a_minute(): void
    {
        RateLimiter::increment('trinket-crafting'.sha1($this->character->user->id), 60, 24);

        $response = $this->actingAs($this->character->user)->postJson('/api/trinket-craft/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(25, RateLimiter::attempts('trinket-crafting'.sha1($this->character->user->id)));
    }

    public function test_refuses_battle_revives_once_the_players_battle_count_reaches_one_hundred_and_fifty(): void
    {
        RateLimiter::increment('battle'.sha1($this->character->user->id), 120, 150);

        $response = $this->actingAs($this->character->user)->postJson('/api/battle-revive/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundred_and_fiftieth_battle_revive_request_in_two_minutes(): void
    {
        RateLimiter::increment('battle'.sha1($this->character->user->id), 120, 149);

        $response = $this->actingAs($this->character->user)->postJson('/api/battle-revive/'.$this->character->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(150, RateLimiter::attempts('battle'.sha1($this->character->user->id)));
    }

    public function test_still_refuses_battle_revives_a_minute_after_the_battle_count_reaches_one_hundred_and_fifty(): void
    {
        $this->actingAs($this->character->user)->postJson('/api/battle-revive/'.$this->character->id);

        RateLimiter::increment('battle'.sha1($this->character->user->id), 120, 149);

        $this->travel(61)->seconds();

        $response = $this->actingAs($this->character->user)->postJson('/api/battle-revive/'.$this->character->id);

        $response->assertStatus(429);
    }

    public function test_refuses_exploration_output_once_the_players_exploration_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('exploration'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/exploration/'.$this->character->id.'/output');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_exploration_output_request_in_a_minute(): void
    {
        RateLimiter::increment('exploration'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/exploration/'.$this->character->id.'/output');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('exploration'.sha1($this->character->user->id)));
    }

    public function test_refuses_dismissing_exploration_once_the_players_exploration_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        RateLimiter::increment('exploration-dismiss'.sha1($this->character->user->id), 120, 150);

        $response = $this->actingAs($this->character->user)->postJson('/api/exploration/'.$this->character->id.'/dismiss');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundred_and_fiftieth_exploration_dismiss_request_in_two_minutes(): void
    {
        RateLimiter::increment('exploration-dismiss'.sha1($this->character->user->id), 120, 149);

        $response = $this->actingAs($this->character->user)->postJson('/api/exploration/'.$this->character->id.'/dismiss');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(150, RateLimiter::attempts('exploration-dismiss'.sha1($this->character->user->id)));
    }

    public function test_still_refuses_dismissing_exploration_a_minute_after_the_exploration_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        $this->actingAs($this->character->user)->postJson('/api/exploration/'.$this->character->id.'/dismiss');

        RateLimiter::increment('exploration-dismiss'.sha1($this->character->user->id), 120, 149);

        $this->travel(61)->seconds();

        $response = $this->actingAs($this->character->user)->postJson('/api/exploration/'.$this->character->id.'/dismiss');

        $response->assertStatus(429);
    }

    public function test_refuses_delve_status_once_the_players_delve_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('delve'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/delve/'.$this->character->id.'/status');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_delve_status_request_in_a_minute(): void
    {
        RateLimiter::increment('delve'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/delve/'.$this->character->id.'/status');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('delve'.sha1($this->character->user->id)));
    }

    public function test_refuses_dismissing_delve_once_the_players_delve_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        RateLimiter::increment('delve-dismiss'.sha1($this->character->user->id), 120, 150);

        $response = $this->actingAs($this->character->user)->postJson('/api/delve/'.$this->character->id.'/dismiss');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundred_and_fiftieth_delve_dismiss_request_in_two_minutes(): void
    {
        RateLimiter::increment('delve-dismiss'.sha1($this->character->user->id), 120, 149);

        $response = $this->actingAs($this->character->user)->postJson('/api/delve/'.$this->character->id.'/dismiss');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(150, RateLimiter::attempts('delve-dismiss'.sha1($this->character->user->id)));
    }

    public function test_still_refuses_dismissing_delve_a_minute_after_the_delve_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        $this->actingAs($this->character->user)->postJson('/api/delve/'.$this->character->id.'/dismiss');

        RateLimiter::increment('delve-dismiss'.sha1($this->character->user->id), 120, 149);

        $this->travel(61)->seconds();

        $response = $this->actingAs($this->character->user)->postJson('/api/delve/'.$this->character->id.'/dismiss');

        $response->assertStatus(429);
    }

    public function test_refuses_stopping_faction_loyalty_automation_once_the_players_faction_loyalty_automation_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('faction-loyalty-automation'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->postJson('/api/faction-loyalty-automation/'.$this->character->id.'/stop');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_faction_loyalty_automation_stop_request_in_a_minute(): void
    {
        RateLimiter::increment('faction-loyalty-automation'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->postJson('/api/faction-loyalty-automation/'.$this->character->id.'/stop');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('faction-loyalty-automation'.sha1($this->character->user->id)));
    }

    public function test_refuses_dismissing_faction_loyalty_automation_warnings_once_the_players_faction_loyalty_automation_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        RateLimiter::increment('faction-loyalty-automation-dismiss'.sha1($this->character->user->id), 120, 150);

        $response = $this->actingAs($this->character->user)->postJson('/api/faction-loyalty-automation/'.$this->character->id.'/warning/dismiss');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundred_and_fiftieth_faction_loyalty_automation_warning_dismiss_request_in_two_minutes(): void
    {
        RateLimiter::increment('faction-loyalty-automation-dismiss'.sha1($this->character->user->id), 120, 149);

        $response = $this->actingAs($this->character->user)->postJson('/api/faction-loyalty-automation/'.$this->character->id.'/warning/dismiss');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(150, RateLimiter::attempts('faction-loyalty-automation-dismiss'.sha1($this->character->user->id)));
    }

    public function test_still_refuses_dismissing_faction_loyalty_automation_warnings_a_minute_after_the_faction_loyalty_automation_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        $this->actingAs($this->character->user)->postJson('/api/faction-loyalty-automation/'.$this->character->id.'/warning/dismiss');

        RateLimiter::increment('faction-loyalty-automation-dismiss'.sha1($this->character->user->id), 120, 149);

        $this->travel(61)->seconds();

        $response = $this->actingAs($this->character->user)->postJson('/api/faction-loyalty-automation/'.$this->character->id.'/warning/dismiss');

        $response->assertStatus(429);
    }

    public function test_refuses_batch_crafting_status_once_the_players_batch_crafting_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('batch-crafting'.sha1($this->character->user->id), 60, 100);

        $response = $this->actingAs($this->character->user)->getJson('/api/batch-crafting/'.$this->character->id.'/status');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_batch_crafting_status_request_in_a_minute(): void
    {
        RateLimiter::increment('batch-crafting'.sha1($this->character->user->id), 60, 99);

        $response = $this->actingAs($this->character->user)->getJson('/api/batch-crafting/'.$this->character->id.'/status');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('batch-crafting'.sha1($this->character->user->id)));
    }

    public function test_refuses_dismissing_batch_crafting_once_the_players_batch_crafting_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        RateLimiter::increment('batch-crafting-dismiss'.sha1($this->character->user->id), 120, 150);

        $response = $this->actingAs($this->character->user)->postJson('/api/batch-crafting/'.$this->character->id.'/dismiss');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundred_and_fiftieth_batch_crafting_dismiss_request_in_two_minutes(): void
    {
        RateLimiter::increment('batch-crafting-dismiss'.sha1($this->character->user->id), 120, 149);

        $response = $this->actingAs($this->character->user)->postJson('/api/batch-crafting/'.$this->character->id.'/dismiss');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(150, RateLimiter::attempts('batch-crafting-dismiss'.sha1($this->character->user->id)));
    }

    public function test_still_refuses_dismissing_batch_crafting_a_minute_after_the_batch_crafting_dismiss_count_reaches_one_hundred_and_fifty(): void
    {
        $this->actingAs($this->character->user)->postJson('/api/batch-crafting/'.$this->character->id.'/dismiss');

        RateLimiter::increment('batch-crafting-dismiss'.sha1($this->character->user->id), 120, 149);

        $this->travel(61)->seconds();

        $response = $this->actingAs($this->character->user)->postJson('/api/batch-crafting/'.$this->character->id.'/dismiss');

        $response->assertStatus(429);
    }
}
