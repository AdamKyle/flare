<?php

namespace Tests\Feature\Game\Core\Middleware;

use App\Game\Core\Events\CharacterProgressChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUser;

class DispatchCharacterProgressChangedTest extends TestCase
{
    use CreateUser, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CharacterProgressChanged::class]);
    }

    public function test_a_successful_player_post_reports_the_characters_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->postJson('/api/character/guide-quest/'.$character->user_id.'/acknowledge-attention')
            ->assertSuccessful();

        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id && $event->userId === $character->user_id,
        );
    }

    public function test_a_player_post_answered_by_a_redirect_reports_the_characters_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->post('/request-email', ['email' => 'nobody@example.com'])
            ->assertRedirect(route('un.ban.request'));

        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id && $event->userId === $character->user_id,
        );
    }

    public function test_a_get_request_does_not_report_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->getJson('/api/character/guide-quest/'.$character->user_id)
            ->assertSuccessful();

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_a_head_request_does_not_report_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->call('HEAD', '/api/character/guide-quest/'.$character->user_id)
            ->assertSuccessful();

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_the_game_heart_beat_does_not_report_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->postJson('/api/game-heart-beat')
            ->assertSuccessful();

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_the_broadcast_authorization_does_not_report_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-guide-quest-completed-toast-'.$character->user_id,
            ])
            ->assertSuccessful();

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_a_failed_request_does_not_report_progress(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $otherCharacter = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $this->actingAs($character->user)
            ->postJson('/api/character/guide-quest/'.$otherCharacter->user_id.'/acknowledge-attention')
            ->assertUnprocessable();

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_a_guest_request_does_not_report_progress(): void
    {
        $this->post('/request-email', ['email' => 'nobody@example.com'])->assertRedirect(route('un.ban.request'));

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_a_user_without_a_character_does_not_report_progress(): void
    {
        $this->actingAs($this->createUser())
            ->post('/request-email', ['email' => 'nobody@example.com'])
            ->assertRedirect(route('un.ban.request'));

        Event::assertNotDispatched(CharacterProgressChanged::class);
    }
}
