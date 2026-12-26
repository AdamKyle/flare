<?php

namespace Tests\Unit\Game\Maps\Services;

use App\Game\Battle\Values\CelestialConjureType;
use App\Game\Core\Items\Values\ItemEffectType;
use App\Game\Maps\Events\RefreshCharacterMap;
use App\Game\Maps\Services\PctService;
use App\Game\Maps\Values\MapName;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCelestials;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateMonster;

class PctServiceTest extends TestCase
{
    use CreateCelestials, CreateCharacterAutomation, CreateItem, CreateMonster, RefreshDatabase;

    private ?CharacterFactory $characterFactory = null;

    private ?PctService $pctService = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();

        $this->pctService = resolve(PctService::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
        $this->pctService = null;
    }

    public function test_use_pct_sends_restriction_message_and_returns_false_when_automation_is_running(): void
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->characterFactory->getCharacter();

        $this->createCharacterAutomation([
            'character_id' => $character->id,
        ]);

        $result = $this->pctService->usePCT($character);

        $this->assertFalse($result);
        Event::assertDispatched(ServerMessageEvent::class, function (ServerMessageEvent $event) {
            return $event->message === 'You cannot do that while Exploration automation is running. Cancel it first.';
        });
    }

    public function test_use_pct_does_not_send_restriction_message_when_no_automation_is_running(): void
    {
        Event::fake([ServerMessageEvent::class]);

        $result = $this->pctService->usePCT($this->characterFactory->getCharacter());

        $this->assertFalse($result);
        Event::assertNotDispatched(ServerMessageEvent::class);
    }

    public function test_use_pct_prefers_characters_own_private_celestial_over_public(): void
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->characterFactory->getCharacter();

        $privateMonster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'name' => 'Owned Private Celestial',
        ]);

        $publicMonster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'name' => 'Public Celestial',
        ]);

        $this->createCelestialFight([
            'monster_id' => $privateMonster->id,
            'character_id' => $character->id,
            'x_position' => 5,
            'y_position' => 5,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PRIVATE,
        ]);

        $this->createCelestialFight([
            'monster_id' => $publicMonster->id,
            'character_id' => null,
            'x_position' => 10,
            'y_position' => 10,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = $this->pctService->usePCT($character, false);

        $this->assertTrue($result);

        Event::assertDispatched(ServerMessageEvent::class, function (ServerMessageEvent $event) {
            return str_contains($event->message, 'Owned Private Celestial');
        });
    }

    public function test_use_pct_gives_directions_to_event_map_celestial_when_character_has_access_item(): void
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->characterFactory->inventoryManagement()->giveItem($this->createItem([
            'type' => 'quest',
            'effect' => ItemEffectType::PURGATORY->value,
        ]))->getCharacter();

        $eventMap = $this->createGameMap([
            'name' => MapName::DELUSIONAL_MEMORIES->value,
        ]);

        $eventMonster = $this->createMonster([
            'game_map_id' => $eventMap->id,
            'name' => 'Event Map Celestial',
        ]);

        $this->createCelestialFight([
            'monster_id' => $eventMonster->id,
            'character_id' => null,
            'x_position' => 12,
            'y_position' => 16,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = $this->pctService->usePCT($character);

        $this->assertTrue($result);

        Event::assertDispatched(ServerMessageEvent::class, function (ServerMessageEvent $event) {
            return $event->message === 'Child! Event Map Celestial is at (X/Y): 12/16 on the: Delusional MemoriesPlane.';
        });
    }

    public function test_use_pct_falls_back_to_non_event_map_celestial_when_character_lacks_access_item(): void
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->characterFactory->getCharacter();

        $eventMap = $this->createGameMap([
            'name' => MapName::DELUSIONAL_MEMORIES->value,
        ]);

        $eventMonster = $this->createMonster([
            'game_map_id' => $eventMap->id,
            'name' => 'Event Map Celestial',
        ]);

        $surfaceMonster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'name' => 'Surface Celestial',
        ]);

        $this->createCelestialFight([
            'monster_id' => $eventMonster->id,
            'character_id' => null,
            'x_position' => 12,
            'y_position' => 16,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $this->createCelestialFight([
            'monster_id' => $surfaceMonster->id,
            'character_id' => null,
            'x_position' => 32,
            'y_position' => 48,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = $this->pctService->usePCT($character);

        $this->assertTrue($result);

        Event::assertDispatched(ServerMessageEvent::class, function (ServerMessageEvent $event) use ($character) {
            return $event->message === 'Child! Surface Celestial is at (X/Y): 32/48 on the: '.$character->map->gameMap->name.'Plane.';
        });
        Event::assertNotDispatched(ServerMessageEvent::class, function (ServerMessageEvent $event) {
            return str_contains($event->message, 'Event Map Celestial');
        });
    }

    public function test_pct_teleport_on_the_same_plane_tells_the_map_to_refresh(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalk')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);

        $character = $this->characterFactory->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $this->createCelestialFight([
            'monster_id' => $monster->id,
            'character_id' => null,
            'x_position' => 48,
            'y_position' => 64,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = resolve(PctService::class)->usePCT($character, true);

        $this->assertTrue($result);
        $this->assertSame(48, $character->refresh()->map->character_position_x);
        $this->assertSame(64, $character->map->character_position_y);
        Event::assertDispatched(RefreshCharacterMap::class, function (RefreshCharacterMap $event) use ($character): bool {
            return $event->userId === $character->user_id;
        });
    }

    public function test_pct_teleport_onto_another_plane_tells_the_map_to_refresh(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $mapTileValue = Mockery::mock(MapTileValue::class);
        $mapTileValue->shouldReceive('setUp')->andReturnSelf();
        $mapTileValue->shouldReceive('canWalk')->andReturn(true);
        $this->instance(MapTileValue::class, $mapTileValue);

        $character = $this->characterFactory->inventoryManagement()->giveItem($this->createItem([
            'type' => 'quest',
            'effect' => ItemEffectType::LABYRINTH->value,
        ]))->getCharacter();
        $labyrinth = $this->createGameMap(['name' => MapName::LABYRINTH->value, 'default' => false, 'can_traverse' => true]);
        $monster = $this->createMonster(['game_map_id' => $labyrinth->id]);
        $this->createCelestialFight([
            'monster_id' => $monster->id,
            'character_id' => null,
            'x_position' => 32,
            'y_position' => 16,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = resolve(PctService::class)->usePCT($character, true);

        $this->assertTrue($result);
        $this->assertSame($labyrinth->id, $character->refresh()->map->game_map_id);
        $this->assertSame(32, $character->map->character_position_x);
        $this->assertSame(16, $character->map->character_position_y);
        Event::assertDispatched(RefreshCharacterMap::class, function (RefreshCharacterMap $event) use ($character): bool {
            return $event->userId === $character->user_id;
        });
    }

    public function test_pct_teleport_without_the_plane_item_does_not_refresh_the_map(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $character = $this->characterFactory->getCharacter();
        $labyrinth = $this->createGameMap(['name' => MapName::LABYRINTH->value, 'default' => false, 'can_traverse' => true]);
        $monster = $this->createMonster(['game_map_id' => $labyrinth->id]);
        $this->createCelestialFight([
            'monster_id' => $monster->id,
            'character_id' => null,
            'x_position' => 32,
            'y_position' => 16,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = resolve(PctService::class)->usePCT($character, true);

        $this->assertFalse($result);
        Event::assertNotDispatched(RefreshCharacterMap::class);
    }

    public function test_pct_directions_do_not_refresh_the_map(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $character = $this->characterFactory->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $this->createCelestialFight([
            'monster_id' => $monster->id,
            'character_id' => null,
            'x_position' => 48,
            'y_position' => 64,
            'damaged_kingdom' => false,
            'stole_treasury' => false,
            'weakened_morale' => false,
            'conjured_at' => now(),
            'current_health' => 100,
            'max_health' => 100,
            'type' => CelestialConjureType::PUBLIC,
        ]);

        $result = resolve(PctService::class)->usePCT($character);

        $this->assertTrue($result);
        Event::assertNotDispatched(RefreshCharacterMap::class);
    }
}
