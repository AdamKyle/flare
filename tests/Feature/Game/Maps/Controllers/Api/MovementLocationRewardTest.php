<?php

namespace Tests\Feature\Game\Maps\Controllers\Api;

use App\Flare\Models\Character;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Core\Items\Values\ItemEffectType;
use App\Game\Maps\Events\MoveTimeOutEvent;
use App\Game\Maps\Values\MapName;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Mockery;
use Mockery\MockInterface;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateLocation;

class MovementLocationRewardTest extends TestCase
{
    use CreateItem, CreateLocation, RefreshDatabase;

    private ?CharacterFactory $characterFactory = null;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(
            MapTileValue::class,
            Mockery::mock(MapTileValue::class, function (MockInterface $mock): void {
                $mock->shouldReceive('setUp')->andReturnSelf();
                $mock->shouldReceive('canWalk')->andReturn(true);
            })
        );
        Cache::put('celestial-spawn-rate', 0);
        Cache::put('monsters', [MapName::SURFACE->value => []]);

        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16);
        $this->character = $this->characterFactory->getCharacter();
    }

    protected function tearDown(): void
    {
        Cache::forget('celestial-spawn-rate');
        Cache::forget('monsters');
        Mockery::close();

        parent::tearDown();

        $this->characterFactory = null;
        $this->character = null;
    }

    public function test_gives_the_quest_reward_item_when_the_character_walks_onto_the_location(): void
    {
        Event::fake([GlobalMessageEvent::class, ServerMessageEvent::class, UpdateCharacterStatus::class, MoveTimeOutEvent::class]);
        $item = $this->createItem(['type' => 'quest']);
        $this->createLocation(['game_map_id' => $this->character->map->game_map_id, 'x' => 32, 'y' => 16, 'quest_reward_item_id' => $item->id]);

        $response = $this->actingAs($this->character->user)->postJson('/api/move/'.$this->character->id, ['character_position_x' => 32, 'character_position_y' => 16]);
        $slot = $this->character->refresh()->inventory->slots()->where('item_id', $item->id)->first();

        $response->assertOk();
        $this->assertSame(1, $this->character->inventory->slots()->where('item_id', $item->id)->count());
        Event::assertNotDispatched(GlobalMessageEvent::class);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event) => $event->message === 'You found: '.$item->affix_name && $event->id === $slot->id);
        Event::assertDispatched(UpdateCharacterStatus::class);
    }

    public function test_announces_the_quest_reward_item_globally_when_it_has_an_effect(): void
    {
        Event::fake([GlobalMessageEvent::class, ServerMessageEvent::class, UpdateCharacterStatus::class, MoveTimeOutEvent::class]);
        $item = $this->createItem(['type' => 'quest', 'effect' => ItemEffectType::LABYRINTH->value]);
        $this->createLocation(['game_map_id' => $this->character->map->game_map_id, 'x' => 32, 'y' => 16, 'quest_reward_item_id' => $item->id]);

        $response = $this->actingAs($this->character->user)->postJson('/api/move/'.$this->character->id, ['character_position_x' => 32, 'character_position_y' => 16]);

        $response->assertOk();
        Event::assertDispatched(GlobalMessageEvent::class, fn (GlobalMessageEvent $event) => $event->message === $this->character->name.' has found: '.$item->affix_name);
    }

    public function test_does_not_give_the_quest_reward_item_again_to_a_character_who_already_owns_it(): void
    {
        Event::fake([GlobalMessageEvent::class, ServerMessageEvent::class, UpdateCharacterStatus::class, MoveTimeOutEvent::class]);
        $item = $this->createItem(['type' => 'quest']);
        $this->characterFactory->inventoryManagement()->giveItem($item);
        $this->createLocation(['game_map_id' => $this->character->map->game_map_id, 'x' => 32, 'y' => 16, 'quest_reward_item_id' => $item->id]);

        $response = $this->actingAs($this->character->user)->postJson('/api/move/'.$this->character->id, ['character_position_x' => 32, 'character_position_y' => 16]);

        $response->assertOk();
        $this->assertSame(1, $this->character->refresh()->inventory->slots()->where('item_id', $item->id)->count());
        Event::assertNotDispatched(UpdateCharacterStatus::class);
    }

    public function test_gives_nothing_when_the_location_has_no_quest_reward_item(): void
    {
        $this->createLocation(['game_map_id' => $this->character->map->game_map_id, 'x' => 32, 'y' => 16]);

        $response = $this->actingAs($this->character->user)->postJson('/api/move/'.$this->character->id, ['character_position_x' => 32, 'character_position_y' => 16]);

        $response->assertOk();
        $this->assertSame(0, $this->character->refresh()->inventory->slots()->count());
    }
}
