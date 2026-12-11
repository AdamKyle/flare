<?php

namespace Tests\Unit\Game\Kingdoms\Handlers;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\Kingdoms\Handlers\SettlerHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameUnit;
use Tests\Traits\CreateKingdom;

class SettlerHandlerTest extends TestCase
{
    use CreateGameUnit, CreateKingdom, RefreshDatabase;

    public function test_taking_a_kingdom_reports_the_attacking_characters_progress_once(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
        $character = $characterFactory->getCharacter();
        $attackingKingdom = $characterFactory->kingdomManagement()->assignKingdom()->getKingdom();
        $defendingKingdom = $this->createKingdom([
            'character_id' => null,
            'game_map_id' => $attackingKingdom->game_map_id,
            'current_morale' => 0.10,
        ]);
        $settler = $this->createGameUnit(['name' => 'Settler', 'reduces_morale_by' => 1.0]);
        $this->createGameUnit(['name' => 'Archer']);
        $kingdomSettler = $this->createKingdomUnit([
            'kingdom_id' => $attackingKingdom->id,
            'game_unit_id' => $settler->id,
            'amount' => 1,
        ]);

        $takenKingdom = (new SettlerHandler)->attemptToSettleKingdom($attackingKingdom, $defendingKingdom, [
            ['name' => 'Settler', 'amount' => 1, 'unit_id' => $kingdomSettler->id],
            ['name' => 'Archer', 'amount' => 5, 'unit_id' => 0],
        ]);

        $this->assertSame($character->id, $takenKingdom->character_id);
        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id,
        );
    }
}
