<?php

namespace Tests\Feature\Game\Info\WhosPlaying\Controllers\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use Tests\Traits\CreateUser;

class WhosPlayingControllerTest extends TestCase
{
    use CreateUser, RefreshDatabase;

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
}
