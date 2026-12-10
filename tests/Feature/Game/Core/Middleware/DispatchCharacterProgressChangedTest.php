<?php

namespace Tests\Feature\Game\Core\Middleware;

use App\Game\Core\Events\CharacterProgressChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class DispatchCharacterProgressChangedTest extends TestCase
{
    use RefreshDatabase;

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
}
