<?php

namespace Tests\Unit\Game\Kingdoms\Jobs;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\Kingdoms\Jobs\CapitalCityUnitRequest;
use App\Game\Kingdoms\Values\CapitalCityQueueStatus;
use App\Game\Kingdoms\Values\KingdomMaxValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameUnit;
use Tests\Traits\CreateKingdom;

class CapitalCityUnitRequestTest extends TestCase
{
    use CreateGameUnit, CreateKingdom, RefreshDatabase;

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

    public function test_a_fully_rejected_capital_city_recruitment_does_not_report_the_characters_progress(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $kingdomManagement = $this->characterFactory->kingdomManagement()->assignKingdom();
        $kingdom = $kingdomManagement->getKingdom();
        $unit = $this->createGameUnit(['name' => 'Archer']);
        $this->createKingdomUnit([
            'kingdom_id' => $kingdom->id,
            'game_unit_id' => $unit->id,
            'amount' => KingdomMaxValue::MAX_UNIT,
        ]);
        $kingdomManagement->assignCapitalCityUnitQueue([
            'unit_request_data' => [[
                'name' => $unit->name,
                'amount' => 5,
                'costs' => ['wood' => 0],
                'secondary_status' => CapitalCityQueueStatus::PROCESSING,
            ]],
            'status' => CapitalCityQueueStatus::PROCESSING,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinute(),
        ]);
        $capitalCityUnitQueue = $kingdomManagement->getCapitalCityUnitQueue();

        CapitalCityUnitRequest::dispatch($capitalCityUnitQueue->id, ['wood' => 0]);

        $this->assertSame(KingdomMaxValue::MAX_UNIT, $kingdom->units()->where('game_unit_id', $unit->id)->first()->amount);
        Event::assertNotDispatched(CharacterProgressChanged::class);
    }

    public function test_a_finished_capital_city_recruitment_reports_the_characters_progress_once(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $character = $this->characterFactory->getCharacter();
        $kingdomManagement = $this->characterFactory->kingdomManagement()->assignKingdom();
        $kingdom = $kingdomManagement->getKingdom();
        $unit = $this->createGameUnit(['name' => 'Archer']);
        $kingdomManagement->assignCapitalCityUnitQueue([
            'unit_request_data' => [[
                'name' => $unit->name,
                'amount' => 5,
                'costs' => ['wood' => 0],
                'secondary_status' => CapitalCityQueueStatus::PROCESSING,
            ]],
            'status' => CapitalCityQueueStatus::PROCESSING,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinute(),
        ]);
        $capitalCityUnitQueue = $kingdomManagement->getCapitalCityUnitQueue();

        CapitalCityUnitRequest::dispatch($capitalCityUnitQueue->id, ['wood' => 0]);

        $this->assertSame(5, $kingdom->units()->where('game_unit_id', $unit->id)->first()->amount);
        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id,
        );
    }
}
