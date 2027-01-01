<?php

namespace App\Game\Character\CharacterInventory\Services;

use App\Flare\Models\Character;
use App\Flare\Models\InventorySet;
use App\Flare\Models\InventorySlot;
use App\Flare\Models\SetSlot;
use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilder;
use App\Game\Character\CharacterInventory\Builders\EquipManyBuilder;
use App\Game\Character\CharacterInventory\Exceptions\EquipItemException;
use App\Game\Character\CharacterInventory\Jobs\DisenchantMany;
use App\Game\Character\CharacterInventory\Transformers\CharacterInventoryCountTransformer;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use App\Game\Core\Items\Values\BulkItemAction;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Skills\Services\DisenchantManyService;
use Facades\App\Game\Core\Items\Pricing\SellItemCalculator;
use Facades\App\Game\Messages\Handlers\ServerMessageHandler;
use Illuminate\Database\Eloquent\Relations\HasMany;
use League\Fractal\Manager;
use League\Fractal\Resource\Item;

class MultiInventoryActionService
{
    use ResponseBuilder;

    /**
     * @param InventorySetService $inventorySetService
     * @param EquipItemService $equipItemService
     * @param EquipManyBuilder $equipManyBuilder
     * @param CharacterInventoryService $characterInventoryService
     * @param DisenchantManyService $disenchantManyService
     * @param Manager $manager
     * @param CharacterInventoryCountTransformer $characterInventoryCountTransformer
     */
    public function __construct(
        private readonly InventorySetService $inventorySetService,
        private readonly EquipItemService $equipItemService,
        private readonly EquipManyBuilder $equipManyBuilder,
        private readonly CharacterInventoryService $characterInventoryService,
        private readonly DisenchantManyService $disenchantManyService,
        private readonly Manager $manager,
        private readonly CharacterInventoryCountTransformer $characterInventoryCountTransformer,
    ) {}

    /**
     * Move the selected inventory slots into one of the character's Inventory Sets.
     *
     * @param Character $character
     * @param int $setId
     * @param array $slotIds
     * @return array
     */
    public function moveManyItemsToSelectedSet(Character $character, int $setId, array $slotIds): array
    {
        $result = [];

        $lastIndex = count($slotIds) - 1;

        foreach ($slotIds as $index => $slotId) {
            $result = $this->inventorySetService->moveItemToSet($character, $slotId, $setId, false, $index === $lastIndex);

            if (! is_null($result) && $result['status'] === 422) {
                return $result;
            }
        }

        $character = $character->refresh();

        return $this->successResult([
            'message' => 'Moved all selected items to: '.$result['moved_to_set_name'].'.',
            'inventory' => $this->characterInventoryService->setCharacter($character)->getInventoryForApi(),
        ]);
    }

    /**
     * Equip the selected inventory slots, stopping at the first item the equip rules refuse.
     *
     * @param Character $character
     * @param array $slotIds
     * @return array
     */
    public function equipManyItems(Character $character, array $slotIds): array
    {
        $itemsToEquip = $this->equipManyBuilder->buildEquipmentArray($character, $slotIds);

        try {
            foreach ($itemsToEquip as $toEquipItem) {
                $this->equipItem($character, $toEquipItem);
            }
        } catch (EquipItemException $exception) {
            $this->rebuildEquippedCharacter($character);

            return $this->errorResult($exception->getMessage());
        }

        $character = $this->rebuildEquippedCharacter($character);

        return $this->successResult([
            'message' => 'Equipped valid items to your character.',
            'inventory' => $this->characterInventoryService->setCharacter($character)->getInventoryForApi(),
        ]);
    }

    /**
     * Sell the selected unequipped inventory slots for gold.
     *
     * @param Character $character
     * @param array $params
     * @return array
     */
    public function sellManyItems(Character $character, array $params): array
    {
        $slotsQuery = $this->selectedInventorySlotsQuery($character, $params, BulkItemAction::SELL->protectedTypes());

        $slots = $slotsQuery->get();

        $totalSoldFor = $slots->sum(fn (InventorySlot $slot) => SellItemCalculator::fetchSalePriceWithAffixes($slot->item));
        $this->addSaleGold($character, $totalSoldFor);
        $character->inventory->slots()->whereIn('id', $slots->pluck('id')->all())->delete();

        $character = $character->refresh();

        event(new UpdateCharacterCurrenciesEvent($character));

        return $this->successResult([
            'message' => 'Sold all items for: '.number_format($totalSoldFor).' Gold (Minus 5% on each sale)',
            'inventory_count' => $this->inventoryCount($character),
        ]);
    }

    /**
     * Sell the selected slots of one of the character's Inventory Sets for gold.
     *
     * @param Character $character
     * @param int $setId
     * @param array $setSlotIds
     * @return array
     */
    public function sellManySetSlots(Character $character, int $setId, array $setSlotIds): array
    {
        $set = $this->findSet($character, $setId);

        if (is_null($set)) {
            return $this->errorResult('Cannot do that.');
        }

        return $this->sellSetSlots($character, $set, $setSlotIds);
    }

    /**
     * Sell every slot of the character's Crafted Items Set for gold.
     *
     * @param Character $character
     * @param int $setId
     * @return array
     */
    public function sellAllCraftedItemsSetSlots(Character $character, int $setId): array
    {
        $set = $this->findBatchCraftingSet($character, $setId);

        if (is_null($set)) {
            return $this->errorResult('Cannot do that.');
        }

        $result = $this->sellSetSlots($character, $set, $set->slots()->pluck('id')->all());

        $result['message'] = str_replace('Sold selected set items', 'Sold all set items', $result['message']);

        return $result;
    }

    /**
     * Queue the enchanted selected slots of one of the character's Inventory Sets for disenchanting.
     *
     * @param Character $character
     * @param int $setId
     * @param array $setSlotIds
     * @return array
     */
    public function disenchantManySetSlots(Character $character, int $setId, array $setSlotIds): array
    {
        $set = $this->findSet($character, $setId);

        if (is_null($set)) {
            return $this->errorResult('Cannot do that.');
        }

        return $this->disenchantSetSlots($character, $set, $setSlotIds);
    }

    /**
     * Queue every enchanted slot of the character's Crafted Items Set for disenchanting.
     *
     * @param Character $character
     * @param int $setId
     * @return array
     */
    public function disenchantAllCraftedItemsSetSlots(Character $character, int $setId): array
    {
        $set = $this->findBatchCraftingSet($character, $setId);

        if (is_null($set)) {
            return $this->errorResult('Cannot do that.');
        }

        $result = $this->disenchantSetSlots($character, $set, $set->slots()->pluck('id')->all());

        $result['message'] = str_replace('Set items are queued', 'All eligible set items are queued', $result['message']);

        return $result;
    }

    /**
     * Disenchant the selected inventory slots through the Disenchant Many service.
     *
     * @param Character $character
     * @param array $params
     * @return array
     */
    public function disenchantManyItems(Character $character, array $params): array
    {
        return $this->disenchantManyService->disenchantMany(
            $this->manager,
            $this->characterInventoryCountTransformer,
            $character,
            $params,
        );
    }

    /**
     * Destroy the selected slots of one of the character's Inventory Sets, keeping artifacts.
     *
     * @param Character $character
     * @param int $setId
     * @param array $setSlotIds
     * @return array
     */
    public function destroyManySetSlots(Character $character, int $setId, array $setSlotIds): array
    {
        $set = $this->findSet($character, $setId);

        if (is_null($set)) {
            return $this->errorResult('Cannot do that.');
        }

        return $this->destroySetSlots($character, $set, $setSlotIds);
    }

    /**
     * Destroy every slot of the character's Crafted Items Set, keeping artifacts.
     *
     * @param Character $character
     * @param int $setId
     * @return array
     */
    public function destroyAllCraftedItemsSetSlots(Character $character, int $setId): array
    {
        $set = $this->findBatchCraftingSet($character, $setId);

        if (is_null($set)) {
            return $this->errorResult('Cannot do that.');
        }

        return $this->destroySetSlots($character, $set, $set->slots()->pluck('id')->all());
    }

    /**
     * Destroy the selected unequipped inventory slots, keeping artifacts.
     *
     * @param Character $character
     * @param array $params
     * @return array
     */
    public function destroyManyItems(Character $character, array $params): array
    {
        $this->selectedInventorySlotsQuery($character, $params, BulkItemAction::DESTROY->protectedTypes())->delete();

        $character = $character->refresh();

        return $this->successResult([
            'message' => 'Destroyed all selected selected items (with exception of artifacts. You must manually delete these powerful items. Click the item, click delete and confirm you want to do this, if you have the item.)',
            'inventory_count' => $this->inventoryCount($character),
        ]);
    }

    /**
     * Find one of the character's Inventory Sets by its id.
     *
     * @param Character $character
     * @param int $setId
     * @return InventorySet|null
     */
    private function findSet(Character $character, int $setId): ?InventorySet
    {
        return $character->inventorySets()->find($setId);
    }

    /**
     * Find one of the character's Inventory Sets only when it is the Crafted Items Set.
     *
     * @param Character $character
     * @param int $setId
     * @return InventorySet|null
     */
    private function findBatchCraftingSet(Character $character, int $setId): ?InventorySet
    {
        $set = $this->findSet($character, $setId);

        if (is_null($set) || ! $set->isBatchCraftingSet()) {
            return null;
        }

        return $set;
    }

    /**
     * Sell the given slots of the found Inventory Set for gold.
     *
     * @param Character $character
     * @param InventorySet $set
     * @param array $setSlotIds
     * @return array
     */
    private function sellSetSlots(Character $character, InventorySet $set, array $setSlotIds): array
    {
        $slots = $set->slots()
            ->whereIn('id', $setSlotIds)
            ->whereHas('item', function ($query) {
                return $query->whereNotIn('type', BulkItemAction::SELL->protectedSetTypes());
            })
            ->with('item')
            ->get();

        $totalSoldFor = $slots->sum(fn (SetSlot $slot) => SellItemCalculator::fetchSalePriceWithAffixes($slot->item));
        $slotCount = $slots->count();
        $this->addSaleGold($character, $totalSoldFor);
        $set->slots()->whereIn('id', $slots->pluck('id')->all())->delete();

        $character = $character->refresh();

        event(new UpdateCharacterCurrenciesEvent($character));
        event(new UpdateCharacterInventoryCountEvent($character));
        ServerMessageHandler::sendBasicMessage($character->user, 'Sold '.$slotCount.' set items for: '.number_format($totalSoldFor).' Gold (Minus 5% tax).');

        return $this->successResult([
            'message' => 'Sold selected set items for: '.number_format($totalSoldFor).' Gold (Minus 5% tax).',
            'inventory' => $this->characterInventoryService->setCharacter($character)->getInventoryForApi(),
        ]);
    }

    /**
     * Queue the enchanted given slots of the found Inventory Set for disenchanting.
     *
     * @param Character $character
     * @param InventorySet $set
     * @param array $setSlotIds
     * @return array
     */
    private function disenchantSetSlots(Character $character, InventorySet $set, array $setSlotIds): array
    {
        $filteredSlots = $set->slots()
            ->whereIn('id', $setSlotIds)
            ->whereHas('item', function ($query) {
                return $query->whereNotIn('type', BulkItemAction::DISENCHANT->protectedSetTypes());
            })
            ->with('item')
            ->get()
            ->filter(function (SetSlot $slot) {
                return ! is_null($slot->item->item_prefix_id) || ! is_null($slot->item->item_suffix_id);
            });

        $itemIdsToDisenchant = $filteredSlots->pluck('item_id')->toArray();

        $set->slots()->whereIn('id', $filteredSlots->pluck('id')->toArray())->delete();

        $character = $character->refresh();

        DisenchantMany::dispatch($character, $itemIdsToDisenchant);

        return $this->successResult([
            'message' => 'Set items are queued for disenchanting. Check Server Messages
            (Scroll down for desktop, click Serve Messages tab). If on mobile scroll down,
            selected Server Messages from the Orange Chat Dropdown.',
            'inventory' => $this->characterInventoryService->setCharacter($character)->getInventoryForApi(),
        ]);
    }

    /**
     * Destroy the given slots of the found Inventory Set, keeping artifacts.
     *
     * @param Character $character
     * @param InventorySet $set
     * @param array $setSlotIds
     * @return array
     */
    private function destroySetSlots(Character $character, InventorySet $set, array $setSlotIds): array
    {
        $set->slots()
            ->whereIn('id', $setSlotIds)
            ->whereHas('item', function ($query) {
                return $query->whereNotIn('type', BulkItemAction::DESTROY->protectedSetTypes());
            })
            ->delete();

        $character = $character->refresh();

        event(new UpdateCharacterInventoryCountEvent($character));

        return $this->successResult([
            'message' => 'Destroyed all selected set items (with exception of artifacts. You must manually delete these powerful items).',
            'inventory' => $this->characterInventoryService->setCharacter($character)->getInventoryForApi(),
        ]);
    }

    /**
     * Build the query for the selected unequipped inventory slots whose items are not of the protected types.
     *
     * @param Character $character
     * @param array $params
     * @param array $protectedTypes
     * @return HasMany
     */
    private function selectedInventorySlotsQuery(Character $character, array $params, array $protectedTypes): HasMany
    {
        $slotsQuery = $character->inventory->slots()
            ->whereHas('item', function ($query) use ($protectedTypes) {
                return $query->whereNotIn('type', $protectedTypes);
            })
            ->where('equipped', false);

        if (isset($params['ids'])) {
            return $slotsQuery->whereIn('id', array_map(static fn ($id): int => (int) $id, (array) $params['ids']));
        }

        return $slotsQuery;
    }

    /**
     * Add the sale gold to the character without going over the gold limit.
     *
     * @param Character $character
     * @param int $totalSoldFor
     * @return void
     */
    private function addSaleGold(Character $character, int $totalSoldFor): void
    {
        $character->update([
            'gold' => min($character->gold + $totalSoldFor, CurrencyLimit::MAX_GOLD),
        ]);
    }

    /**
     * Return the character's flat bag counts.
     *
     * @param Character $character
     * @return array
     */
    private function inventoryCount(Character $character): array
    {
        return $this->manager->createData(new Item($character, $this->characterInventoryCountTransformer))->toArray()['data'];
    }

    /**
     * Equip one prepared item through the equip rules.
     *
     * @param Character $character
     * @param array $equipParams
     * @return void
     */
    private function equipItem(Character $character, array $equipParams): void
    {
        $this->equipItemService->setRequest($equipParams)
            ->setCharacter($character)
            ->replaceItem();
    }

    /**
     * Rebuild the attack data and send the bag count for a character whose equipped gear changed.
     *
     * @param Character $character
     * @return Character
     */
    private function rebuildEquippedCharacter(Character $character): Character
    {
        $character = $character->refresh();

        CharacterAttackTypesCacheBuilder::dispatch($character);

        event(new UpdateCharacterInventoryCountEvent($character));

        return $character;
    }
}
