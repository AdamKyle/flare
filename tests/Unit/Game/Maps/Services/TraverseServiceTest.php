<?php

namespace Tests\Unit\Game\Maps\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GameMap;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsBroadcastEvent;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\Setup\Maps\TraverseServiceFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;

class TraverseServiceTest extends TestCase
{
    use CreateGameMap, RefreshDatabase;

    private ?GameMap $oldGameMap = null;

    private ?GameMap $newGameMap = null;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->oldGameMap = $this->createGameMap();
        $this->newGameMap = $this->createGameMap();
        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $this->newGameMap)->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->oldGameMap = null;
        $this->newGameMap = null;
        $this->character = null;
    }

    public function test_update_actions_refreshes_the_character_map_details_for_the_client(): void
    {
        Event::fake([UpdateCharacterBaseDetailsBroadcastEvent::class]);

        $newGameMap = $this->newGameMap;

        (new TraverseServiceFactory)->build()->updateActions($newGameMap->id, $this->character, $this->oldGameMap);

        Event::assertDispatched(UpdateCharacterBaseDetailsBroadcastEvent::class, function (UpdateCharacterBaseDetailsBroadcastEvent $event) use ($newGameMap) {
            return $event->character['game_map_id'] === $newGameMap->id && $event->character['map_name'] === $newGameMap->name;
        });
    }

    public function test_update_actions_tells_the_public_statistics_channel_the_map_population_changed(): void
    {
        Event::fake([WhosPlayingStatisticsUpdated::class]);

        (new TraverseServiceFactory)->build()->updateActions($this->newGameMap->id, $this->character, $this->oldGameMap);

        Event::assertDispatchedTimes(WhosPlayingStatisticsUpdated::class, 1);
    }
}
