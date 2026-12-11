<?php

namespace Tests\Unit\Game\Kingdoms\Jobs;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\Kingdoms\Jobs\MoveUnits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameBuilding;
use Tests\Traits\CreateGameBuildingUnit;
use Tests\Traits\CreateGameUnit;
use Tests\Traits\CreateKingdom;
use Tests\Traits\CreateUnitMovementQueue;

class MoveUnitsTest extends TestCase
{
    use CreateGameBuilding, CreateGameBuildingUnit, CreateGameUnit, CreateKingdom, CreateUnitMovementQueue, RefreshDatabase;

    public function test_units_arriving_home_report_the_characters_progress_once(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
        $character = $characterFactory->getCharacter();
        $kingdom = $characterFactory->kingdomManagement()->assignKingdom()->getKingdom();
        $unit = $this->createGameUnit(['name' => 'Archer']);
        $this->createGameBuildingUnit([
            'game_building_id' => $this->createGameBuilding()->id,
            'game_unit_id' => $unit->id,
            'required_level' => 1,
        ]);
        $kingdomUnit = $this->createKingdomUnit([
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => 10,
        ]);
        $movement = $this->createUnitMovementQueue([
            'character_id' => $character->id,
            'from_kingdom_id' => $kingdom->id,
            'to_kingdom_id' => $kingdom->id,
            'units_moving' => [['unit_id' => $kingdomUnit->id, 'amount' => 5]],
            'is_returning' => true,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinute(),
        ]);

        MoveUnits::dispatch($movement->id);

        $this->assertSame(15, $kingdomUnit->refresh()->amount);
        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id,
        );
    }
}
