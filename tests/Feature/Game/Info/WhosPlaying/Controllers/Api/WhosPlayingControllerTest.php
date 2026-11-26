<?php

namespace Tests\Feature\Game\Info\WhosPlaying\Controllers\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;
use Tests\Traits\CreateUserSiteAccessStatistics;

class WhosPlayingControllerTest extends TestCase
{
    use CreateUser, CreateUserLoginDuration, CreateUserSiteAccessStatistics, RefreshDatabase;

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

    public function test_charts_the_average_session_length_of_each_day_in_the_period(): void
    {
        $this->travelTo('2026-01-08 12:00:00');
        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-08 10:00:00',
            'logged_out_at' => '2026-01-08 10:20:00',
            'last_heart_beat' => '2026-01-08 10:20:00',
            'last_activity' => '2026-01-08 10:20:00',
            'duration_in_seconds' => 1200,
        ]);

        $response = $this->getJson('/api/information/whos-playing/session-length?period=14');

        $response->assertOk();
        $response->assertJsonCount(15, 'labels');
        $response->assertJsonPath('labels.14', '2026-01-08');
        $response->assertJsonPath('data.14', 20);
    }

    public function test_charts_the_session_length_over_seven_days_by_default(): void
    {
        $this->travelTo('2026-01-08 12:00:00');

        $response = $this->getJson('/api/information/whos-playing/session-length');

        $response->assertOk();
        $response->assertJsonCount(8, 'labels');
    }

    public function test_rejects_the_online_now_period_for_the_session_length_chart(): void
    {
        $response = $this->getJson('/api/information/whos-playing/session-length?period=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
    }

    public function test_charts_the_logins_and_sign_ups_of_each_day_in_the_period(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->createUserSiteAccessStatistics([
            'amount_signed_in' => 5,
            'amount_registered' => 2,
            'created_at' => '2026-01-01 10:00:00',
        ]);

        $response = $this->getJson('/api/information/whos-playing/activity?period=14');

        $response->assertOk();
        $response->assertJsonCount(15, 'labels');
        $response->assertJsonPath('logins.14', 5);
        $response->assertJsonPath('sign_ups.14', 2);
    }

    public function test_rejects_the_online_now_period_for_the_activity_chart(): void
    {
        $response = $this->getJson('/api/information/whos-playing/activity?period=0');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('period');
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
