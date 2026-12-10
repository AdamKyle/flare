<?php

namespace Tests\Unit\Game\Kingdoms\Jobs;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\Kingdoms\Jobs\CapitalCityBuildingRequest;
use App\Game\Kingdoms\Values\CapitalCityQueueStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class CapitalCityBuildingRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_finished_capital_city_upgrade_reports_the_characters_progress_once(): void
    {
        Event::fake([CharacterProgressChanged::class]);

        $characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
        $character = $characterFactory->getCharacter();
        $capitalCity = $characterFactory->kingdomManagement()->assignKingdom([
            'is_capital' => true,
            'x_position' => 16,
            'y_position' => 16,
        ])->getKingdom();
        $targetKingdomManagement = $characterFactory->kingdomManagement()
            ->assignKingdom(['x_position' => 32, 'y_position' => 16])
            ->assignBuilding(['max_level' => 5], ['level' => 1]);
        $targetKingdom = $targetKingdomManagement->getKingdom();
        $building = $targetKingdom->buildings()->first();
        $targetKingdomManagement->assignCapitalCityBuildingQueue([
            'requested_kingdom' => $capitalCity->id,
            'status' => CapitalCityQueueStatus::PROCESSING,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinute(),
        ], [
            'secondary_status' => CapitalCityQueueStatus::PROCESSING,
        ]);
        $capitalCityBuildingQueue = $targetKingdomManagement->getCapitalCityBuildingQueue();

        CapitalCityBuildingRequest::dispatch($capitalCityBuildingQueue->id);

        $this->assertSame(2, $building->refresh()->level);
        Event::assertDispatchedTimes(CharacterProgressChanged::class, 1);
        Event::assertDispatched(
            CharacterProgressChanged::class,
            fn (CharacterProgressChanged $event): bool => $event->characterId === $character->id,
        );
    }
}
