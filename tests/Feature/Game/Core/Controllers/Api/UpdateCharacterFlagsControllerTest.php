<?php

namespace Tests\Feature\Game\Core\Controllers\Api;

use App\Flare\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class UpdateCharacterFlagsControllerTest extends TestCase
{
    use RefreshDatabase;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory())->createBaseCharacter()->givePlayerLocation()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_turn_off_intro_slides_turns_off_the_intro_page(): void
    {
        $this->character->user()->update([
            'show_intro_page' => true,
        ]);

        $this->actingAs($this->character->user)
            ->call('POST', '/api/update-player-flags/turn-off-intro/'.$this->character->id);

        $character = $this->character->refresh();

        $this->assertFalse($character->user->show_intro_page);
    }
}
