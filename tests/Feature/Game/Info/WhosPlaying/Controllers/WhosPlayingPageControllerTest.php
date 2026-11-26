<?php

namespace Tests\Feature\Game\Info\WhosPlaying\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUserLoginDuration;

class WhosPlayingPageControllerTest extends TestCase
{
    use CreateUserLoginDuration, RefreshDatabase;

    public function test_renders_the_page_for_a_visitor_who_is_not_logged_in(): void
    {
        $response = $this->get(route('game.whos-playing'));

        $response->assertOk();
        $response->assertSee('id="whos-playing-app"', false);
    }

    public function test_updates_the_last_activity_of_a_logged_in_visitor_with_an_open_session(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $loginDuration = $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 11:40:00',
            'last_heart_beat' => '2026-01-01 11:40:00',
            'duration_in_seconds' => null,
        ]);

        $response = $this->actingAs($character->user)->get(route('game.whos-playing'));

        $response->assertOk();
        $this->assertSame('2026-01-01 12:00:00', $loginDuration->refresh()->last_activity->toDateTimeString());
    }
}
