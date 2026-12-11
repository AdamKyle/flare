<?php

namespace Tests\Unit\Game\Kingdoms\Jobs;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\Kingdoms\Jobs\CapitalCityUnitRequest;
use App\Game\Kingdoms\Values\CapitalCityQueueStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameUnit;

class CapitalCityUnitRequestTest extends TestCase
{
    use CreateGameUnit, RefreshDatabase;

    public function test_a_finished_capital_city_recruitment_reports_the_characters_progress_once(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
        $character = $characterFactory->getCharacter();
        $kingdomManagement = $characterFactory->kingdomManagement()->assignKingdom();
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
