<?php

namespace Tests\Unit\Game\Core\Listeners;

use App\Game\Core\Events\UpdateBaseCharacterInformation;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class UpdateCharacterCurrenciesListenerTest extends TestCase
{
    use RefreshDatabase;

    private ?CharacterFactory $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_currency_update_is_sent_on_the_character_channel_with_only_the_currencies(): void
    {
        Event::fake([UpdateBaseCharacterInformation::class]);

        $character = $this->character->getCharacter();
        $character->update([
            'gold' => 1000,
            'gold_dust' => 200,
            'shards' => 30,
            'copper_coins' => 4,
        ]);

        event(new UpdateCharacterCurrenciesEvent($character->refresh()));

        Event::assertDispatched(UpdateBaseCharacterInformation::class, function (UpdateBaseCharacterInformation $event) {
            return $event->character === [
                'gold' => 1000,
                'gold_dust' => 200,
                'shards' => 30,
                'copper_coins' => 4,
            ];
        });
    }
}
