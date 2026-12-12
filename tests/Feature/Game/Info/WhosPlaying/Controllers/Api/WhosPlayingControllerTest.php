<?php

namespace Tests\Feature\Game\Info\WhosPlaying\Controllers\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class WhosPlayingControllerTest extends TestCase
{
    use CreateCharacterAutomation, CreateUser, CreateUserLoginDuration, RefreshDatabase;

    public function test_returns_the_summary_to_a_visitor_who_is_not_logged_in(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->createUser(['created_at' => '2026-01-01 11:30:00']);

        $response = $this->getJson('/api/information/whos-playing/summary');

        $response->assertOk();
        $response->assertExactJson([
            'online_now' => 0,
            'signup_summary' => ['today' => 1, 'last_hour' => 1, 'last_month' => 1, 'last_year' => 1],
            'login_summary' => ['today' => 0, 'last_hour' => 0, 'last_month' => 0, 'last_year' => 0],
        ]);
    }

    public function test_allows_a_visitor_their_sixtieth_request_in_a_minute(): void
    {
        RateLimiter::increment(md5('whos-playing'.'127.0.0.1'), 60, 59);

        $response = $this->getJson('/api/information/whos-playing/summary');

        $response->assertOk();
    }

    public function test_limits_a_visitor_to_sixty_requests_a_minute(): void
    {
        RateLimiter::increment(md5('whos-playing'.'127.0.0.1'), 60, 60);

        $response = $this->getJson('/api/information/whos-playing/summary');

        $response->assertStatus(429);
    }

    public function test_lists_the_characters_online_now_when_no_period_is_given(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $response = $this->getJson('/api/information/whos-playing/characters');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', $character->name);
        $response->assertJsonPath('data.0.duration', 3600);
    }

    public function test_reads_the_automations_of_the_characters_online_in_one_query(): void
    {
        $this->travelTo('2026-01-01 12:00:00');

        foreach (range(1, 3) as $position) {
            $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
            $this->createCharacterAutomation(['character_id' => $character->id]);
            $this->createUserLoginDuration([
                'user_id' => $character->user_id,
                'logged_in_at' => '2026-01-01 11:00:00',
                'last_heart_beat' => '2026-01-01 11:55:00',
                'last_activity' => '2026-01-01 11:55:00',
            ]);
        }

        DB::enableQueryLog();

        $response = $this->getJson('/api/information/whos-playing/characters');

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $automationQueries = collect($queries)->filter(fn (array $query): bool => str_contains($query['query'], 'from `character_automations`'));

        $response->assertOk();
        $this->assertSame([true, true, true], array_column($response->json('data'), 'currently_exploring'));
        $this->assertCount(1, $automationQueries);
    }

    public function test_pages_ten_characters_at_a_time_by_default(): void
    {
        $response = $this->getJson('/api/information/whos-playing/characters');

        $response->assertOk();
        $response->assertJsonPath('meta.pagination.per_page', 10);
    }

    public function test_lists_the_time_played_by_each_character_over_the_period(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);

        $response = $this->getJson('/api/information/whos-playing/characters?period=7');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', $character->name);
        $response->assertJsonPath('data.0.duration', 600);
    }

    public function test_returns_only_the_requested_page_of_characters(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $first = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $first->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $second = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $second->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $response = $this->getJson('/api/information/whos-playing/characters?per_page=1&page=2');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('meta.pagination.current_page', 2);
        $response->assertJsonPath('meta.pagination.total', 2);
        $response->assertJsonPath('meta.can_load_more', false);
    }

    public function test_rejects_a_period_that_is_not_offered(): void
    {
        $response = $this->getJson('/api/information/whos-playing/characters?period=5');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
    }

    public function test_rejects_a_page_size_below_one(): void
    {
        $response = $this->getJson('/api/information/whos-playing/characters?per_page=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
    }

    public function test_rejects_a_page_below_one(): void
    {
        $response = $this->getJson('/api/information/whos-playing/characters?page=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('page');
    }

    public function test_rejects_more_than_fifty_characters_per_page(): void
    {
        $response = $this->getJson('/api/information/whos-playing/characters?per_page=51');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
    }

    public function test_counts_the_characters_online_on_each_map(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $response = $this->getJson('/api/information/whos-playing/maps');

        $response->assertOk();
        $response->assertExactJson(['counts' => [$character->map->game_map_id => 1]]);
    }
}
