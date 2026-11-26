<?php

namespace Tests\Unit\Game\Maps\Services;

use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsBroadcastEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\Setup\Maps\TraverseServiceFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;

class TraverseServiceTest extends TestCase
{
    use CreateGameMap, RefreshDatabase;

    public function test_update_actions_refreshes_the_character_map_details_for_the_client(): void
    {
        Event::fake([UpdateCharacterBaseDetailsBroadcastEvent::class]);

        $oldGameMap = $this->createGameMap();
        $newGameMap = $this->createGameMap();
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $newGameMap)->getCharacter();

        (new TraverseServiceFactory)->build()->updateActions($newGameMap->id, $character, $oldGameMap);

        Event::assertDispatched(UpdateCharacterBaseDetailsBroadcastEvent::class, function (UpdateCharacterBaseDetailsBroadcastEvent $event) use ($newGameMap) {
            return $event->character['game_map_id'] === $newGameMap->id && $event->character['map_name'] === $newGameMap->name;
        });
    }
}
