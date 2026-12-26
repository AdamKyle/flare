<?php

namespace Tests\Unit\Game\Maps\Services;

use App\Flare\Models\Kingdom;
use App\Game\Automation\Values\AutomationType;
use App\Game\Core\Combat\Values\AttackType;
use App\Game\Maps\Services\TeleportService;
use App\Game\Maps\Services\WalkingService;
use App\Game\Maps\Values\LocationType;
use App\Game\Maps\Values\MapName;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateLocation;

class TeleportServiceMovementRulesTest extends TestCase
{
    use CreateCharacterAutomation, CreateGameMap, CreateItem, CreateLocation, RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::forget('celestial-spawn-rate');

        parent::tearDown();
    }

    public function test_teleporting_onto_surface_water_without_the_item_names_the_missing_quest_item(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnWater')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => $event->message === 'You are missing a specific quest item for that. Click the map name under the map to see what item you need.');
    }

    public function test_teleporting_onto_dungeon_death_water_without_the_item_names_the_missing_quest_item(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnDeathWater')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::DUNGEONS->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => str_starts_with($event->message, 'You are missing a specific quest item'));
    }

    public function test_teleporting_onto_hell_magma_without_the_item_names_the_missing_quest_item(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnMagma')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::HELL->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => str_starts_with($event->message, 'You are missing a specific quest item'));
    }

    public function test_teleporting_onto_ice_plane_ice_without_the_item_names_the_missing_quest_item(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnIcePlaneIce')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::ICE_PLANE->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => str_starts_with($event->message, 'You are missing a specific quest item'));
    }

    public function test_teleporting_onto_delusional_memories_water_without_the_item_names_the_missing_quest_item(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnDelusionalMemoriesWater')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::DELUSIONAL_MEMORIES->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => str_starts_with($event->message, 'You are missing a specific quest item'));
    }

    public function test_teleporting_onto_purgatory_water_warns_of_the_void(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnPurgatoryWater')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::PURGATORY->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => $event->message === 'You would slip away into the void if you tried to go that way, child!');
    }

    public function test_teleporting_onto_twisted_memories_water_warns_of_distorted_memories(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnTwistedMemoriesWater')->andReturn(false);
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::TWISTED_MEMORIES->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => $event->message === 'Your own memories would become too distorted and you would be lost to your darkness child!');
    }

    public function test_teleporting_into_a_location_without_its_quest_item_is_refused_with_the_item_name(): void
    {
        Event::fake([ServerMessageEvent::class]);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnWater')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $item = $this->createItem(['type' => 'quest', 'name' => 'Gate Key']);
        $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 32, 'required_quest_item_id' => $item->id]);

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character);

        $this->assertSame(422, $result['status']);
        $this->assertSame(16, $character->refresh()->map->character_position_x);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => $event->message === 'Cannot enter this location without a Gate Key');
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

    public function test_teleporting_onto_an_ordinary_location_moves_the_character_without_traversing(): void
    {
        Cache::put('celestial-spawn-rate', 0);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnWater')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 32]);

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character, true);

        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['has_traversed']);
        $this->assertSame(32, $character->refresh()->map->character_position_x);
    }

    public function test_teleporting_on_a_plane_with_no_tile_rule_moves_the_character(): void
    {
        Cache::put('celestial-spawn-rate', 0);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $this->instance(MapTileValue::class, $mapTileValue);
        $gameMap = $this->createGameMap(['name' => MapName::SHADOW_PLANE->value, 'default' => false]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $gameMap)->getCharacter();

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 32)->setCost(0)->setTimeOutValue(0)->teleport($character, true);

        $this->assertSame(200, $result['status']);
        $this->assertSame(32, $character->refresh()->map->character_position_x);
    }

    public function test_teleporting_while_exploring_from_a_special_location_is_refused(): void
    {
        Cache::put('celestial-spawn-rate', 0);
        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalkOnWater')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createCharacterAutomation([
            'character_id' => $character->id,
            'type' => AutomationType::EXPLORING->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
            'attack_type' => AttackType::ATTACK->value,
            'started_in_special_location' => true,
        ]);
        $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 16]);

        $result = resolve(TeleportService::class)->setCoordinatesToTravelTo(32, 16)->setCost(0)->setTimeOutValue(0)->teleport($character->refresh(), true);

        $this->assertSame(422, $result['status']);
        $this->assertSame(16, $character->refresh()->map->character_position_x);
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
