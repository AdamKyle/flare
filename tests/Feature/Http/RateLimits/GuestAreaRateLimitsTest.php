<?php

namespace Tests\Feature\Http\RateLimits;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use Tests\Traits\CreateItem;

class GuestAreaRateLimitsTest extends TestCase
{
    use CreateItem, RefreshDatabase;

    public function test_refuses_the_login_page_once_the_visitors_site_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('site'.sha1('|127.0.0.1'), 60, 100);

        $response = $this->get('/login');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_login_page_request_in_a_minute(): void
    {
        RateLimiter::increment('site'.sha1('|127.0.0.1'), 60, 99);

        $response = $this->get('/login');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('site'.sha1('|127.0.0.1')));
    }

    public function test_refuses_the_item_page_once_the_visitors_game_pages_count_reaches_one_hundred(): void
    {
        $item = $this->createItem();

        RateLimiter::increment('game-pages'.sha1('|127.0.0.1'), 60, 100);

        $response = $this->get('/items/'.$item->id);

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_item_page_request_in_a_minute(): void
    {
        $item = $this->createItem();

        RateLimiter::increment('game-pages'.sha1('|127.0.0.1'), 60, 99);

        $response = $this->get('/items/'.$item->id);

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('game-pages'.sha1('|127.0.0.1')));
    }

    public function test_refuses_the_whos_playing_page_once_the_visitors_whos_playing_page_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('whos-playing-page'.sha1('|127.0.0.1'), 60, 100);

        $response = $this->get('/whos-playing');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_whos_playing_page_request_in_a_minute(): void
    {
        RateLimiter::increment('whos-playing-page'.sha1('|127.0.0.1'), 60, 99);

        $response = $this->get('/whos-playing');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('whos-playing-page'.sha1('|127.0.0.1')));
    }

    public function test_refuses_the_quest_tree_once_the_visitors_information_count_reaches_one_hundred(): void
    {
        RateLimiter::increment('information'.sha1('|127.0.0.1'), 60, 100);

        $response = $this->getJson('/api/information/quests/tree');

        $response->assertStatus(429);
    }

    public function test_allows_the_hundredth_quest_tree_request_in_a_minute(): void
    {
        RateLimiter::increment('information'.sha1('|127.0.0.1'), 60, 99);

        $response = $this->getJson('/api/information/quests/tree');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(100, RateLimiter::attempts('information'.sha1('|127.0.0.1')));
    }

    public function test_refuses_the_items_list_once_the_visitors_items_count_reaches_twenty(): void
    {
        RateLimiter::increment('items'.sha1('|127.0.0.1'), 60, 20);

        $response = $this->getJson('/api/items-list');

        $response->assertStatus(429);
    }

    public function test_allows_the_twentieth_items_list_request_in_a_minute(): void
    {
        RateLimiter::increment('items'.sha1('|127.0.0.1'), 60, 19);

        $response = $this->getJson('/api/items-list');

        $this->assertNotSame(429, $response->getStatusCode());
        $this->assertSame(20, RateLimiter::attempts('items'.sha1('|127.0.0.1')));
    }
}
