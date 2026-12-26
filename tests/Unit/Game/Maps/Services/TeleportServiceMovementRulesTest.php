<?php

namespace Tests\Unit\Game\Maps\Services;

use App\Flare\Models\Kingdom;
use App\Game\Maps\Services\TeleportService;
use App\Game\Maps\Services\WalkingService;
use App\Game\Maps\Values\LocationType;
use App\Game\Maps\Values\MapName;
use App\Game\Maps\Values\MapTileValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateLocation;

class TeleportServiceMovementRulesTest extends TestCase
{
    use CreateGameMap, CreateItem, CreateLocation, RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::forget('celestial-spawn-rate');

        parent::tearDown();
    }

    public function test_teleporting_to_coordinates_off_the_grid_is_refused(): void
    {
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnWater')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(17, 17)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        $this->assertSame('Invalid coordinates', $result['message']);
    }

    public function test_teleporting_onto_the_twisted_gate_moves_the_character_to_twisted_memories(): void
    {
        Cache::put('celestial-spawn-rate', 0);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnWater')->andReturn(true);
        $mapTileValue->shouldReceive('canWalk')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $twistedMemories = $this->createGameMap(['name' => MapName::TWISTED_MEMORIES->value, 'default' => false]);
        $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 32, 'type' => LocationType::TWISTED_GATE->value]);

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character, true);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['has_traversed']);
        $this->assertSame($twistedMemories->id, $character->refresh()->map->game_map_id);
    }

    public function test_walking_onto_an_owned_kingdom_records_the_walk(): void
    {
        Cache::put('celestial-spawn-rate', 0);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalk')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->kingdomManagement()
            ->assignKingdom(['x_position' => 32, 'y_position' => 16, 'last_walked' => now()->subDays(5)])
            ->getCharacter();

        $walkingService = resolve(WalkingService::class);
        $walkingService->setCoordinatesToTravelTo(32, 16);
        $walkingService->movePlayerToNewLocation($character);

        $this->assertTrue(Kingdom::where('character_id', $character->id)->first()->last_walked->isToday());
    }
}
