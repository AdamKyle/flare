<?php

namespace Tests\Unit\Game\Kingdoms\Jobs;

use App\Flare\Models\UnitInQueue;
use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\Kingdoms\Jobs\RecruitUnits;
use App\Game\Kingdoms\Values\KingdomMaxValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameBuilding;
use Tests\Traits\CreateGameBuildingUnit;
use Tests\Traits\CreateGameUnit;
use Tests\Traits\CreateKingdom;

class RecruitUnitsTest extends TestCase
{
    use CreateGameBuilding, CreateGameBuildingUnit, CreateGameUnit, CreateKingdom, RefreshDatabase;

    private ?CharacterFactory $characterFactory = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        $this->characterFactory = null;

        parent::tearDown();
    }

    public function test_completion_rejects_over_maximum_queue_and_refunds_resources(): void
    {
        $kingdom = $this->characterFactory->kingdomManagement()->assignKingdom([
            'current_wood' => 0,
            'current_clay' => 0,
            'current_stone' => 0,
            'current_iron' => 0,
            'current_population' => 0,
            'max_wood' => 1000,
            'max_clay' => 1000,
            'max_stone' => 1000,
            'max_iron' => 1000,
            'max_population' => 1000,
        ])->getKingdom();
        $unit = $this->createGameUnit([
            'wood_cost' => 10,
            'clay_cost' => 10,
            'stone_cost' => 10,
            'iron_cost' => 10,
            'required_population' => 1,
        ]);
        $this->createKingdomUnit([
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => KingdomMaxValue::MAX_UNIT,
        ]);
        $queue = $this->createUnitQueue([
            'character_id' => $this->characterFactory->getCharacter()->id,
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => 1,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);

        RecruitUnits::dispatch($unit, $kingdom, 1, $queue->id);

        $kingdom = $kingdom->refresh();

        $this->assertNull(UnitInQueue::find($queue->id));
        $this->assertSame(10, $kingdom->current_wood);
        $this->assertSame(KingdomMaxValue::MAX_UNIT, $kingdom->units()->where('game_unit_id', $unit->id)->first()->amount);
    }

    public function test_rejected_recruitment_does_not_report_the_characters_progress(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $kingdom = $this->characterFactory->kingdomManagement()->assignKingdom()->getKingdom();
        $unit = $this->createGameUnit();
        $this->createKingdomUnit([
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => KingdomMaxValue::MAX_UNIT,
        ]);
        $queue = $this->createUnitQueue([
            'character_id' => $this->characterFactory->getCharacter()->id,
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => 1,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);

        RecruitUnits::dispatch($unit, $kingdom, 1, $queue->id);

        $this->assertSame(KingdomMaxValue::MAX_UNIT, $kingdom->units()->where('game_unit_id', $unit->id)->first()->amount);
        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_finished_recruitment_reports_the_characters_progress_once(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $character = $this->characterFactory->getCharacter();
        $kingdom = $this->characterFactory->kingdomManagement()->assignKingdom()->getKingdom();
        $unit = $this->createGameUnit();
        $this->createGameBuildingUnit([
            'game_building_id' => $this->createGameBuilding()->id,
            'game_unit_id' => $unit->id,
            'required_level' => 1,
        ]);
        $queue = $this->createUnitQueue([
            'character_id' => $character->id,
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => 5,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);

        RecruitUnits::dispatch($unit, $kingdom, 5, $queue->id);

        $this->assertSame(5, $kingdom->units()->where('game_unit_id', $unit->id)->first()->amount);
        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id,
        );
    }
}
