<?php

namespace Tests\Unit\Game\Core\Services;

use App\Game\Core\Services\DropCheckService;
use App\Game\Messages\Events\GlobalMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateMonster;

class DropCheckServiceApplyPlannedDropsTest extends TestCase
{
    use CreateItem, CreateMonster, RefreshDatabase;

    public function test_duplicate_planned_item_ids_are_applied_as_separate_rewards(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $item = $this->createItem(['type' => 'weapon']);

        resolve(DropCheckService::class)->applyPlannedDrops($character, $monster, [
            'game_map_bonus' => 0.0,
            'looting_chance' => 0.0,
            'drops' => [
                ['item_id' => $item->id, 'is_mythic' => false, 'source' => 'monster_drop'],
                ['item_id' => $item->id, 'is_mythic' => false, 'source' => 'monster_drop'],
            ],
        ]);

        $this->assertSame(2, $character->refresh()->inventory->slots()->where('item_id', $item->id)->count());
    }

    public function test_a_missing_planned_item_is_skipped_without_blocking_other_planned_items(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $item = $this->createItem(['type' => 'weapon']);

        resolve(DropCheckService::class)->applyPlannedDrops($character, $monster, [
            'game_map_bonus' => 0.0,
            'looting_chance' => 0.0,
            'drops' => [
                ['item_id' => 999999999, 'is_mythic' => false, 'source' => 'monster_drop'],
                ['item_id' => $item->id, 'is_mythic' => false, 'source' => 'monster_drop'],
            ],
        ]);

        $this->assertSame(1, $character->refresh()->inventory->slots()->where('item_id', $item->id)->count());
    }

    public function test_a_planned_mythic_item_is_applied_through_the_mythic_routing_flag(): void
    {
        Event::fake([GlobalMessageEvent::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $item = $this->createItem(['type' => 'weapon']);

        resolve(DropCheckService::class)->applyPlannedDrops($character, $monster, [
            'game_map_bonus' => 0.0,
            'looting_chance' => 0.0,
            'drops' => [
                ['item_id' => $item->id, 'is_mythic' => true, 'source' => 'king_celestial_mythic'],
            ],
        ]);

        $this->assertTrue($character->refresh()->inventory->slots()->where('item_id', $item->id)->exists());
        Event::assertDispatched(GlobalMessageEvent::class, fn (GlobalMessageEvent $event): bool => str_contains($event->message, 'mythical item'));
    }
}
