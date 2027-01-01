<?php

namespace Tests\Unit\Game\Character\CharacterInventory\Services;

use App\Flare\Models\Character;
use App\Game\Character\CharacterInventory\Services\MultiInventoryActionService;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Events\UpdateBaseCharacterInformation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateInventorySets;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateItemAffix;

class MultiInventoryActionInventoryServiceTest extends TestCase
{
    use CreateInventorySets, CreateItem, CreateItemAffix, RefreshDatabase;

    private ?CharacterFactory $characterFactory;

    private ?Character $character;

    private ?MultiInventoryActionService $multiInventoryActionService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)->createBaseCharacter();
        $this->character = $this->characterFactory->getCharacter();
        $this->multiInventoryActionService = resolve(MultiInventoryActionService::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
        $this->character = null;
        $this->multiInventoryActionService = null;
    }

    public function test_bulk_inventory_selling_updates_gold_and_deletes_selected_slots(): void
    {
        $firstItem = $this->createItem(['cost' => 100]);
        $secondItem = $this->createItem(['cost' => 200]);
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($firstItem)
            ->giveItem($secondItem)
            ->getCharacter();
        $slotIds = $character->inventory->slots->pluck('id')->all();

        $this->multiInventoryActionService->sellManyItems($character, $slotIds);

        $this->assertSame(0, $character->refresh()->inventory->slots()->count());
        $this->assertSame(295, $character->refresh()->gold);
    }

    public function test_bulk_inventory_selling_caps_gold_at_the_gold_limit(): void
    {
        $item = $this->createItem(['cost' => 100]);
        $character = $this->characterFactory
            ->inventoryManagement()
            ->giveItem($item)
            ->getCharacter();
        $character->update(['gold' => CurrencyLimit::MAX_GOLD - 50]);

        $this->multiInventoryActionService->sellManyItems($character->refresh(), []);

        $this->assertSame(CurrencyLimit::MAX_GOLD, $character->refresh()->gold);
    }

    public function test_selling_set_slots_caps_gold_at_the_gold_limit(): void
    {
        $item = $this->createItem(['cost' => 100]);
        $inventorySetManagement = $this->characterFactory
            ->inventorySetManagement()
            ->createInventorySets()
            ->putItemInSet($item, 0);
        $character = $inventorySetManagement->getCharacter();
        $setId = $inventorySetManagement->getInventorySetId(0);
        $setSlotIds = $character->inventorySets()->find($setId)->slots()->pluck('id')->all();
        $character->update(['gold' => CurrencyLimit::MAX_GOLD - 50]);

        $this->multiInventoryActionService->sellManySetSlots($character->refresh(), $setId, $setSlotIds);

        $this->assertSame(CurrencyLimit::MAX_GOLD, $character->refresh()->gold);
    }

    public function test_bulk_inventory_selling_sends_the_new_gold_on_the_character_channel(): void
    {
        Event::fake([UpdateBaseCharacterInformation::class]);

        $item = $this->createItem(['cost' => 100]);
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($item)
            ->getCharacter();
        $startingGold = $character->gold;
        $slotId = $character->inventory->slots->first()->id;

        $this->multiInventoryActionService->sellManyItems($character, ['ids' => [$slotId]]);

        $character = $character->refresh();

        $this->assertGreaterThan($startingGold, $character->gold);
        $this->assertSame(0, $character->inventory->slots()->count());

        Event::assertDispatched(UpdateBaseCharacterInformation::class, function (UpdateBaseCharacterInformation $event) use ($character) {
            return ($event->character['gold'] ?? null) === $character->gold;
        });
    }

    public function test_destroy_many_items_removes_only_the_selected_slots(): void
    {
        $keepItem = $this->createItem();
        $destroyItem = $this->createItem();
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($keepItem)
            ->giveItem($destroyItem)
            ->getCharacter();
        $destroySlotId = $character->inventory->slots()->where('item_id', $destroyItem->id)->first()->id;
        $keepSlotId = $character->inventory->slots()->where('item_id', $keepItem->id)->first()->id;

        $this->multiInventoryActionService->destroyManyItems($character, ['ids' => [$destroySlotId]]);

        $this->assertSame(0, $character->inventory->slots()->where('id', $destroySlotId)->count());
        $this->assertSame(1, $character->inventory->slots()->where('id', $keepSlotId)->count());
    }

    public function test_destroy_many_items_reports_the_destroyed_items_once(): void
    {
        $item = $this->createItem();
        $character = $this->characterFactory->inventoryManagement()->giveItem($item)->getCharacter();
        $slotId = $character->inventory->slots()->where('item_id', $item->id)->first()->id;

        $result = $this->multiInventoryActionService->destroyManyItems($character, ['ids' => [$slotId]]);

        $this->assertStringStartsWith('Destroyed all selected items (with exception of artifacts.', $result['message']);
    }

    public function test_move_many_items_to_selected_set_moves_all_selected_items_and_reports_the_destination_set(): void
    {
        $firstItem = $this->createItem();
        $secondItem = $this->createItem();
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($firstItem)
            ->giveItem($secondItem)
            ->getCharacter();
        $set = $this->createInventorySet(['character_id' => $character->id]);
        $slotIds = $character->inventory->slots->pluck('id')->all();

        $result = $this->multiInventoryActionService->moveManyItemsToSelectedSet($character, $set->id, $slotIds);

        $this->assertSame(200, $result['status']);
        $this->assertSame('Moved all selected items to: Set 1.', $result['message']);
        $this->assertSame(2, $set->refresh()->slots()->count());
        $this->assertSame(0, $character->inventory->slots()->count());
    }

    public function test_move_many_items_to_selected_set_stops_and_returns_error_when_a_move_fails(): void
    {
        $item = $this->createItem();
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($item)
            ->getCharacter();
        $set = $this->createInventorySet(['character_id' => $character->id]);
        $validSlotId = $character->inventory->slots()->where('item_id', $item->id)->first()->id;

        $result = $this->multiInventoryActionService->moveManyItemsToSelectedSet($character, $set->id, [999999, $validSlotId]);

        $this->assertSame(422, $result['status']);
        $this->assertSame('Either the slot or the inventory set does not exist.', $result['message']);
        $this->assertSame(1, $character->inventory->slots()->where('id', $validSlotId)->count());
        $this->assertSame(0, $set->refresh()->slots()->count());
    }

    public function test_equip_many_items_returns_the_refusal_when_a_second_unique_is_selected(): void
    {
        $equippedUnique = $this->createItem([
            'type' => 'helmet',
            'item_prefix_id' => $this->createItemAffix(['randomly_generated' => true])->id,
        ]);
        $selectedUnique = $this->createItem([
            'type' => 'body',
            'item_prefix_id' => $this->createItemAffix(['randomly_generated' => true])->id,
        ]);
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->inventoryManagement()
            ->giveItem($equippedUnique, true, 'helmet')
            ->giveItem($selectedUnique)
            ->getCharacter();
        $slotId = $character->inventory->slots()->where('item_id', $selectedUnique->id)->first()->id;

        $result = $this->multiInventoryActionService->equipManyItems($character, [$slotId]);

        $this->assertSame(422, $result['status']);
        $this->assertSame('Cannot equip another unique.', $result['message']);
        $this->assertFalse($character->inventory->slots()->where('id', $slotId)->first()->equipped);
    }

    public function test_equip_many_items_rebuilds_the_character_sheet_when_a_later_item_is_refused(): void
    {
        Event::fake([UpdateBaseCharacterInformation::class]);

        $equippedUnique = $this->createItem([
            'type' => 'helmet',
            'item_prefix_id' => $this->createItemAffix(['randomly_generated' => true])->id,
        ]);
        $bodyItem = $this->createItem(['type' => 'body']);
        $selectedUnique = $this->createItem([
            'type' => 'leggings',
            'item_prefix_id' => $this->createItemAffix(['randomly_generated' => true])->id,
        ]);
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->inventoryManagement()
            ->giveItem($equippedUnique, true, 'helmet')
            ->giveItem($bodyItem)
            ->giveItem($selectedUnique)
            ->getCharacter();
        $bodySlotId = $character->inventory->slots()->where('item_id', $bodyItem->id)->first()->id;
        $uniqueSlotId = $character->inventory->slots()->where('item_id', $selectedUnique->id)->first()->id;

        $result = $this->multiInventoryActionService->equipManyItems($character, [$bodySlotId, $uniqueSlotId]);

        $this->assertSame(422, $result['status']);
        $this->assertSame('Cannot equip another unique.', $result['message']);
        $this->assertTrue($character->inventory->slots()->where('id', $bodySlotId)->first()->equipped);

        Event::assertDispatched(UpdateBaseCharacterInformation::class, function (UpdateBaseCharacterInformation $event) {
            return array_diff(array_keys($event->character), ['inventory_count', 'gold', 'gold_dust', 'shards', 'copper_coins']) !== [];
        });
    }

    public function test_equip_many_items_equips_matching_items(): void
    {
        $item = $this->createItem(['type' => 'body']);
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->inventoryManagement()
            ->giveItem($item)
            ->getCharacter();
        $slotId = $character->inventory->slots()->where('item_id', $item->id)->first()->id;

        $result = $this->multiInventoryActionService->equipManyItems($character, [$slotId]);

        $this->assertSame(200, $result['status']);
        $this->assertSame('Equipped valid items to your character.', $result['message']);
        $this->assertTrue($character->inventory->slots()->where('id', $slotId)->first()->equipped);
    }

    public function test_disenchant_many_items_returns_no_eligible_items_message_when_nothing_matches(): void
    {
        $character = $this->character;

        $result = $this->multiInventoryActionService->disenchantManyItems($character, []);

        $this->assertSame(200, $result['status']);
        $this->assertSame('No eligible items to disenchant.', $result['message']);
    }

    public function test_bulk_inventory_selling_returns_a_flat_bag_count(): void
    {
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($this->createItem(['cost' => 100]))
            ->giveItem($this->createItem(['cost' => 100]))
            ->getCharacter();
        $slotId = $character->inventory->slots->first()->id;

        $result = $this->multiInventoryActionService->sellManyItems($character, ['ids' => [$slotId]]);

        $this->assertSame($character->inventory_max, $result['inventory_count']['inventory_max']);
        $this->assertSame(1, $result['inventory_count']['inventory_count']);
    }

    public function test_destroy_many_items_returns_a_flat_bag_count(): void
    {
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($this->createItem())
            ->giveItem($this->createItem())
            ->getCharacter();
        $slotId = $character->inventory->slots->first()->id;

        $result = $this->multiInventoryActionService->destroyManyItems($character, ['ids' => [$slotId]]);

        $this->assertSame($character->inventory_max, $result['inventory_count']['inventory_max']);
        $this->assertSame(1, $result['inventory_count']['inventory_count']);
    }

    public function test_disenchant_many_items_returns_a_flat_bag_count(): void
    {
        $item = $this->createItem(['item_prefix_id' => $this->createItemAffix()->id]);
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->inventoryManagement()
            ->giveItem($item)
            ->giveItem($this->createItem())
            ->getCharacter();
        $slotId = $character->inventory->slots->firstWhere('item_id', $item->id)->id;

        $result = $this->multiInventoryActionService->disenchantManyItems($character, ['ids' => [$slotId]]);

        $this->assertSame($character->inventory_max, $result['inventory_count']['inventory_max']);
        $this->assertSame(1, $result['inventory_count']['inventory_count']);
    }

    public function test_disenchant_many_items_with_nothing_eligible_returns_a_flat_bag_count(): void
    {
        $character = (new CharacterFactory)
            ->createBaseCharacter()
            ->inventoryManagement()
            ->giveItem($this->createItem())
            ->getCharacter();

        $result = $this->multiInventoryActionService->disenchantManyItems($character, []);

        $this->assertSame($character->inventory_max, $result['inventory_count']['inventory_max']);
        $this->assertSame(1, $result['inventory_count']['inventory_count']);
    }
}
