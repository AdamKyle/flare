<?php

namespace App\Game\Character\CharacterInventory\Services;

use App\Flare\Models\Character;
use App\Flare\Models\InventorySet;
use App\Flare\Models\InventorySlot;
use App\Flare\Models\Item;
use App\Flare\Models\SetSlot;
use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilder;
use App\Game\Character\CharacterInventory\Validations\SetHandsValidation;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use App\Game\Core\Items\Values\ItemType;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Npcs\Actions\LabyrinthOracle\Events\LabyrinthOracleUpdate;

class InventorySetService
{
    use ResponseBuilder;

    /**
     * @param SetHandsValidation $setHandsValidation
     */
    public function __construct(
        private readonly SetHandsValidation $setHandsValidation,
    ) {}

    /**
     * Move an inventory slot's item into the inventory set and recalculate whether the set can be equipped.
     *
     * @param InventorySet $inventorySet
     * @param InventorySlot $slot
     * @return void
     */
    public function assignItemToSet(InventorySet $inventorySet, InventorySlot $slot): void
    {
        if ($inventorySet->isBatchCraftingSet()) {
            return;
        }

        $inventorySet->slots()->create([
            'inventory_set_id' => $inventorySet->id,
            'item_id' => $slot->item_id,
        ]);

        $inventorySet = $inventorySet->refresh();

        $inventorySet->update([
            'can_be_equipped' => $this->isSetEquippable($inventorySet),
        ]);

        $slot->delete();
    }

    /**
     * Return the item counts per type of the inventory set when the character owns it.
     *
     * @param Character $character
     * @param InventorySet $inventorySet
     * @return array
     */
    public function fetchSetEquippablityDetails(Character $character, InventorySet $inventorySet): array
    {
        if ($inventorySet->character_id !== $character->id) {
            return $this->errorResult('Not allowed to access a set you do not own.');
        }

        $data = $inventorySet->slots()
            ->join('items as items', 'items.id', '=', 'set_slots.item_id')
            ->whereNotNull('set_slots.item_id')
            ->groupBy('items.type')
            ->selectRaw('items.type as type, COUNT(*) as count')
            ->get()
            ->map(static fn (object $row): array => [
                'type' => $row->type,
                'count' => (int) $row->count,
            ])
            ->all();

        return $this->successResult($data);
    }

    /**
     * Put an item into the inventory set and recalculate whether the set can be equipped.
     *
     * @param InventorySet $set
     * @param Item $item
     * @return SetSlot|null
     */
    public function putItemIntoSet(InventorySet $set, Item $item): ?SetSlot
    {
        if ($set->isBatchCraftingSet()) {
            return null;
        }

        $setSlot = $set->slots()->create([
            'inventory_set_id' => $set->id,
            'item_id' => $item->id,
        ]);

        $set = $set->refresh();

        $set->update([
            'can_be_equipped' => $this->isSetEquippable($set),
        ]);

        return $setSlot;
    }

    /**
     * Move an inventory slot's item into one of the character's inventory sets.
     *
     * @param Character $character
     * @param int $slotId
     * @param int $setId
     * @param bool $fireEvents
     * @param bool $isLast
     * @return array|null
     */
    public function moveItemToSet(Character $character, int $slotId, int $setId, bool $fireEvents = true, bool $isLast = false): ?array
    {
        $slot = $character->inventory->slots()->find($slotId);
        $inventorySet = $character->inventorySets()->find($setId);

        if (is_null($slot) || is_null($inventorySet)) {

            return $this->errorResult('Either the slot or the inventory set does not exist.');
        }

        if ($inventorySet->isBatchCraftingSet()) {
            return $this->errorResult('You cannot manually move items into the Batch Crafting set.');
        }

        $itemName = $slot->item->affix_name;

        $this->assignItemToSet($inventorySet, $slot);

        $character = $character->refresh();

        if ($fireEvents) {
            event(new UpdateCharacterBaseDetailsEvent($character));

            event(new LabyrinthOracleUpdate($character));

            event(new UpdateCharacterInventoryCountEvent($character));

            return $this->successResult([
                'message' => $itemName.' Has been moved to: '.$this->resolveMovedToSetName($character, $inventorySet),
            ]);
        }

        if (! $isLast) {
            return null;
        }

        $setName = $this->resolveMovedToSetName($character, $inventorySet);

        event(new UpdateCharacterInventoryCountEvent($character));

        return $this->successResult([
            'message' => $itemName.' Has been moved to: '.$setName,
            'moved_to_set_name' => $setName,
        ]);
    }

    /**
     * Return the set's name, or its position label when the set has no name.
     *
     * @param Character $character
     * @param InventorySet $inventorySet
     * @return string
     */
    private function resolveMovedToSetName(Character $character, InventorySet $inventorySet): string
    {
        if (! is_null($inventorySet->name)) {
            return $inventorySet->name;
        }

        $index = $character->inventorySets->search(function ($set) use ($inventorySet) {
            return $set->id === $inventorySet->id;
        });

        return 'Set '.$index + 1;
    }

    /**
     * Move an item from the character's unequipped inventory set back into their inventory.
     *
     * @param Character $character
     * @param int $inventorySetId
     * @param int $slotIdToRemove
     * @return array
     */
    public function removeItemFromInventorySet(Character $character, int $inventorySetId, int $slotIdToRemove): array
    {

        $inventorySet = $character->inventorySets->find($inventorySetId);

        if (is_null($inventorySet)) {
            return $this->errorResult('Not allowed to do that.');
        }

        if ($inventorySet->is_equipped) {
            return $this->errorResult('You cannot move an equipped item into your inventory from this set. Unequip the set first.');
        }

        $slot = $inventorySet->slots->find($slotIdToRemove);

        if (is_null($slot)) {
            return $this->errorResult('Item does not exist in this set.');
        }

        $item = $slot->item;

        if (! $this->putItemFromInventorySetBackIntoCharacterInventory($character, $inventorySet, $item)) {
            return $this->errorResult('Not enough inventory space to put this item back into your inventory.');
        }

        if (! is_null($inventorySet->name)) {
            $setName = $inventorySet->name;
        } else {
            $index = $character->inventorySets->search(function ($set) use ($inventorySetId) {
                return $set->id === $inventorySetId;
            });

            $setName = 'Set '.$index + 1;
        }

        event(new UpdateCharacterBaseDetailsEvent($character));

        event(new UpdateCharacterInventoryCountEvent($character));

        return $this->successResult([
            'message' => 'Removed '.$item->affix_name.' from '.$setName.' and placed back into your inventory.',
        ]);
    }

    /**
     * Move the items of the character's inventory set back into their inventory.
     *
     * @param Character $character
     * @param InventorySet $inventorySet
     * @return array
     */
    public function emptySet(Character $character, InventorySet $inventorySet): array
    {
        if ($character->isInventoryFull()) {
            return $this->errorResult('Your inventory is full. Cannot remove items from set.');
        }

        if ($character->id !== $inventorySet->character_id) {
            return $this->errorResult('Cannot do that.');
        }

        $originalInventorySetCount = $inventorySet->slots->count();

        if ($originalInventorySetCount > max(0, $character->inventory_max - $character->getInventoryCount())) {
            return $this->errorResult('Your inventory does not have enough room to empty this set.');
        }

        $itemsRemoved = 0;

        foreach ($inventorySet->slots as $slot) {
            if ($this->putItemFromInventorySetBackIntoCharacterInventory($character, $inventorySet, $slot->item)) {
                $itemsRemoved += 1;

                continue;
            }

            break;
        }

        $setIndex = $character->inventorySets->search(function ($set) use ($inventorySet) {
            return $set->id === $inventorySet->id;
        });

        if (is_null($inventorySet->name)) {
            $setName = 'Set '.$setIndex + 1;
        } else {
            $setName = $inventorySet->name;
        }

        $character = $character->refresh();

        event(new UpdateCharacterBaseDetailsEvent($character));

        event(new UpdateCharacterInventoryCountEvent($character));

        return $this->successResult([
            'message' => 'Removed '.$itemsRemoved.' of '.$originalInventorySetCount.' items from '.$setName.'. If all items were not moved over, it is because your inventory became full.',
        ]);
    }

    /**
     * Move an item from the inventory set back into the character's inventory when the inventory is not full.
     *
     * @param Character $character
     * @param InventorySet $inventorySet
     * @param Item $item
     * @return bool
     */
    public function putItemFromInventorySetBackIntoCharacterInventory(Character $character, InventorySet $inventorySet, Item $item): bool
    {
        if ($character->isInventoryFull()) {
            return false;
        }

        $slotWithItem = $inventorySet->slots->filter(function ($slot) use ($item) {
            return $slot->item_id === $item->id;
        })->first();

        $character->inventory->slots()->create([
            'inventory_id' => $character->inventory->id,
            'item_id' => $slotWithItem->item_id,
        ]);

        $slotWithItem->delete();

        $inventorySet = $inventorySet->refresh();

        $inventorySet->update([
            'can_be_equipped' => $this->isSetEquippable($inventorySet),
        ]);

        return true;
    }

    /**
     * Equip the inventory set in place of the character's currently equipped items and return the refreshed character.
     *
     * @param Character $character
     * @param InventorySet $inventorySet
     * @return Character
     */
    public function equipInventorySet(Character $character, InventorySet $inventorySet): Character
    {
        $equippedInventorySet = $character->inventorySets()->where('is_equipped', true)->first();

        if (! is_null($equippedInventorySet)) {
            $equippedInventorySet->slots()->update(['equipped' => false]);
            $equippedInventorySet->update(['is_equipped' => false]);
        } else {
            $character->inventory->slots()->where('equipped', true)->update(['equipped' => false]);
        }

        $data = [];

        $armourPositions = ['body', 'leggings', 'feet', 'sleeves', 'sleeves', 'helmet', 'gloves'];

        foreach ($inventorySet->slots as $slot) {
            if (in_array($slot->item->type, ItemType::validWeapons())) {
                $data = $this->setPositionEquipData($slot, $data, 'left-hand', 'right-hand');
            }

            if ($slot->item->type === 'shield') {
                $data = $this->setPositionEquipData($slot, $data, 'left-hand', 'right-hand');
            }

            if (in_array($slot->item->type, ['bow', 'hammer', 'stave'])) {
                $data[$slot->id] = [
                    'item_id' => $slot->item->id,
                    'equipped' => true,
                    'position' => 'left-hand',
                ];
            }

            if ($slot->item->type === 'ring') {
                $data = $this->setPositionEquipData($slot, $data, 'ring-one', 'ring-two');
            }

            if ($slot->item->type === 'spell-damage' || $slot->item->type === 'spell-healing') {
                $data = $this->setPositionEquipData($slot, $data, 'spell-one', 'spell-two');
            }

            if ($slot->item->type === 'trinket') {
                $data[$slot->id] = [
                    'item_id' => $slot->item->id,
                    'equipped' => true,
                    'position' => 'trinket',
                ];
            }

            if ($slot->item->type === 'artifact') {
                $data[$slot->id] = [
                    'item_id' => $slot->item->id,
                    'equipped' => true,
                    'position' => 'artifact',
                ];
            }

            if (in_array($slot->item->default_position, $armourPositions)) {
                $data = $this->setArmourEquipData($slot, $data, $slot->item->default_position);
            }
        }

        foreach ($data as $slotId => $slotData) {
            $inventorySet->slots()->find($slotId)->update($slotData);
        }

        $inventorySet->update(['is_equipped' => true]);

        return $character->refresh();
    }

    /**
     * Unequip the inventory set and every one of its slots.
     *
     * @param InventorySet $inventorySet
     * @return void
     */
    public function unEquipInventorySet(InventorySet $inventorySet): void
    {
        $inventorySet->slots()->update(['equipped' => false]);
        $inventorySet->update(['is_equipped' => false]);
    }

    /**
     * Repair legacy Trinket and Artifact slot positions on an already-equipped inventory set.
     *
     * @param InventorySet $inventorySet
     * @return void
     */
    public function normalizeEquippedSetSlotPositions(InventorySet $inventorySet): void
    {
        if ($inventorySet->is_equipped !== true) {
            return;
        }

        $inventorySet->loadMissing('slots.item');

        foreach ($inventorySet->slots as $slot) {
            $this->normalizeEquippedSetSlotPosition($slot);
        }
    }

    /**
     * Persist the canonical equipped position for a Trinket or Artifact set slot when it is not already canonical.
     *
     * @param SetSlot $slot
     * @return void
     */
    private function normalizeEquippedSetSlotPosition(SetSlot $slot): void
    {
        $canonicalPosition = $this->resolveCanonicalEquippedSetSlotPosition($slot);

        if (is_null($canonicalPosition)) {
            return;
        }

        if ($slot->equipped === true && $slot->position === $canonicalPosition) {
            return;
        }

        $slot->update([
            'equipped' => true,
            'position' => $canonicalPosition,
        ]);
    }

    /**
     * Resolve the canonical equipped position for a Trinket or Artifact set slot.
     *
     * @param SetSlot $slot
     * @return string|null
     */
    private function resolveCanonicalEquippedSetSlotPosition(SetSlot $slot): ?string
    {
        return match (ItemType::tryFrom($slot->item->type)) {
            ItemType::TRINKET => 'trinket',
            ItemType::ARTIFACT => 'artifact',
            default => null,
        };
    }

    /**
     * Determine whether the inventory set's items obey the set equipping rules.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    public function isSetEquippable(InventorySet $inventorySet): bool
    {

        if ($inventorySet->slots->isEmpty()) {
            return true;
        }

        if (! $this->setHandsValidation->isInventorySetHandPositionsValid($inventorySet)) {
            return false;
        }

        $validArmour = ['body', 'leggings', 'feet', 'sleeves', 'helmet', 'gloves'];

        foreach ($validArmour as $armourType) {
            if (! $this->hasArmour($inventorySet, $armourType)) {
                return false;
            }
        }

        if (! $this->hasTrinkets($inventorySet)) {
            return false;
        }

        if (! $this->hasRings($inventorySet)) {
            return false;
        }

        if (! $this->hasSpells($inventorySet)) {
            return false;
        }

        if (! $this->hasArtifacts($inventorySet)) {
            return false;
        }

        return $this->containsValidSpecialTypeAmount($inventorySet);
    }

    /**
     * Unequip the character's equipped inventory set and rebuild their attack data cache.
     *
     * @param Character $character
     * @return array
     */
    public function unequipSet(Character $character): array
    {
        $inventorySet = $character->inventorySets()->where('is_equipped', true)->first();
        $inventoryIndex = $character->inventorySets->search(function ($set) {
            return $set->is_equipped;
        });

        $this->unEquipInventorySet($inventorySet);

        $this->updateCharacterAttackDataCache($character);

        $inventoryName = 'Set '.$inventoryIndex + 1;

        if (! is_null($inventorySet->name)) {
            $inventoryName = $inventorySet->name;
        }

        return $this->successResult([
            'message' => 'Unequipped '.$inventoryName.'.',
        ]);
    }

    /**
     * Equip the character's inventory set when it is allowed and rebuild their attack data cache.
     *
     * @param Character $character
     * @param InventorySet $inventorySet
     * @return array
     */
    public function equipSet(Character $character, InventorySet $inventorySet): array
    {
        if ($inventorySet->isBatchCraftingSet()) {
            return $this->errorResult('Batch Crafting set cannot be equipped.');
        }

        if (! $inventorySet->can_be_equipped) {
            return $this->errorResult('Set cannot be equipped. It violates the set rules.');
        }

        if ($inventorySet->character_id !== $character->id) {
            return $this->errorResult('Cannot do that.');
        }

        $this->equipInventorySet($character, $inventorySet);

        $character->refresh();

        $setIndex = $character->inventorySets->search(function ($set) {
            return $set->is_equipped;
        });

        $character = $character->refresh();

        $this->updateCharacterAttackDataCache($character);

        $inventoryName = 'Set '.$setIndex + 1;
        $set = $inventorySet->refresh();

        if (! is_null($set->name)) {
            $inventoryName = $set->name;
        }

        return $this->successResult([
            'message' => $inventoryName.' is now equipped',
        ]);
    }

    /**
     * Dispatch the attack data cache rebuild for the refreshed character.
     *
     * @param Character $character
     * @return void
     */
    protected function updateCharacterAttackDataCache(Character $character): void
    {
        CharacterAttackTypesCacheBuilder::dispatch($character->refresh());
    }

    /**
     * Determine whether the inventory set holds at most one piece of the armour type.
     *
     * @param InventorySet $inventorySet
     * @param string $type
     * @return bool
     */
    protected function hasArmour(InventorySet $inventorySet, string $type): bool
    {
        $items = collect($inventorySet->slots->filter(function ($slot) use ($type) {
            return $slot->item->type === $type;
        })->all());

        if ($items->count() > 1) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the inventory set holds at most two rings.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    protected function hasRings(InventorySet $inventorySet): bool
    {
        $rings = collect($inventorySet->slots->filter(function ($slot) {
            return $slot->item->type === 'ring';
        }));

        if ($rings->count() > 2) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the inventory set holds at most one trinket.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    protected function hasTrinkets(InventorySet $inventorySet): bool
    {
        $trinkets = collect($inventorySet->slots->filter(function ($slot) {
            return $slot->item->type === 'trinket';
        }));

        if ($trinkets->count() > 1) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the inventory set holds at most one artifact.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    public function hasArtifacts(InventorySet $inventorySet): bool
    {
        $artifacts = collect($inventorySet->slots->filter(function ($slot) {
            return $slot->item->type === 'artifact';
        }));

        if ($artifacts->count() > 1) {
            return false;
        }

        return true;
    }

    /**
     * Rename the character's inventory set when none of their other sets already has that name.
     *
     * @param Character $character
     * @param int|string $setId
     * @param string $setName
     * @return array
     */
    public function renameInventorySet(Character $character, $setId, string $setName): array
    {
        $inventorySet = $character->inventorySets->firstWhere('id', $setId);

        if (is_null($inventorySet)) {

            return $this->errorResult('Set does not exist.');
        }

        if ($inventorySet->isBatchCraftingSet()) {
            return $this->errorResult('Batch Crafting set cannot be renamed.');
        }

        if ($character->inventorySets->where('name', $setName)->isNotEmpty()) {
            return $this->errorResult('You already have a set with this name. Pick something else.');
        }

        $inventorySet->update([
            'name' => $setName,
        ]);

        return $this->successResult([
            'message' => 'Renamed set to: '.$setName,
        ]);
    }

    /**
     * Move the character's equipped items into their empty inventory set and mark that set equipped.
     *
     * @param Character $character
     * @param int $setId
     * @return array
     */
    public function saveEquippedItemsToSet(Character $character, int $setId): array
    {
        $currentlyEquipped = $character->inventory->slots->filter(function ($slot) {
            return $slot->equipped;
        });

        $inventorySet = $character->inventorySets()->find($setId);

        if (is_null($inventorySet)) {
            return $this->errorResult('Set does not exist.');
        }

        if ($inventorySet->isBatchCraftingSet()) {
            return $this->errorResult('Cannot save equipped items to the Batch Crafting set.');
        }

        if ($inventorySet->slots->isNotEmpty()) {
            return $this->errorResult('Set must be empty.');
        }

        foreach ($currentlyEquipped as $equipped) {
            $inventorySet->slots()->create(array_merge(['inventory_set_id' => $inventorySet->id], $equipped->getAttributes()));

            $equipped->delete();
        }

        $inventorySet->update([
            'is_equipped' => true,
        ]);

        $character = $character->refresh();

        $setIndex = $character->inventorySets->search(function ($set) {
            return $set->is_equipped;
        });

        $setName = 'Set '.$setIndex + 1;

        if (! is_null($inventorySet->name)) {
            $setName = $inventorySet->name;
        }

        event(new UpdateCharacterBaseDetailsEvent($character));

        return $this->successResult([
            'message' => $setName.' is now equipped (equipment has been moved to the set).',
        ]);
    }

    /**
     * Determine whether the inventory set holds one healing and one damage spell at most, or up to two spells of one kind.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    protected function hasSpells(InventorySet $inventorySet)
    {
        $healingSpells = collect($inventorySet->slots->filter(function ($slot) {
            return $slot->item->type === 'spell-healing';
        }));

        $damageSpells = collect($inventorySet->slots->filter(function ($slot) {
            return $slot->item->type === 'spell-damage';
        }));

        if ($damageSpells->count() > 2) {
            return false;
        }

        if ($healingSpells->count() > 2) {
            return false;
        }

        if ($healingSpells->count() > 1 && $damageSpells->count() >= 1) {
            return false;
        }

        if ($healingSpells->count() >= 1 && $damageSpells->count() > 1) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the inventory set holds at most one unique, mythic or cosmic item in total.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    protected function containsValidSpecialTypeAmount(InventorySet $inventorySet): bool
    {
        $amountOfUniques = $inventorySet->slots->filter(function ($slot) {
            return ! $slot->item->is_mythic;
        })->filter(function ($slot) {
            return ! $slot->item->is_cosmic;
        })->filter(function ($slot) {
            if (! is_null($slot->item->itemPrefix)) {
                if ($slot->item->itemPrefix->randomly_generated) {
                    return $slot;
                }
            }

            if (! is_null($slot->item->itemSuffix)) {
                if ($slot->item->itemSuffix->randomly_generated) {
                    return $slot;
                }
            }
        })->count();

        if ($amountOfUniques > 1) {
            return false;
        }

        $mythicCount = $inventorySet->slots->where('item.is_mythic', '=', true)->count();

        if ($mythicCount > 1) {
            return false;
        }

        $cosmicCount = $inventorySet->slots->where('item.is_cosmic', '=', true)->count();

        if ($cosmicCount > 1) {
            return false;
        }

        if ($amountOfUniques === 1) {
            return $mythicCount === 0 && $cosmicCount == 0;
        }

        if ($mythicCount === 1) {
            return $amountOfUniques === 0 && $cosmicCount == 0;
        }

        if ($cosmicCount === 1) {
            return $amountOfUniques === 0 && $mythicCount == 0;
        }

        return true;
    }

    /**
     * Add the slot's equip data at the default position, or at the opposite position when the default is taken.
     *
     * @param SetSlot $slot
     * @param array $data
     * @param string $defaultPosition
     * @param string $oppositePosition
     * @return array
     */
    protected function setPositionEquipData(SetSlot $slot, array $data, string $defaultPosition, string $oppositePosition): array
    {
        $hasHand = collect($data)->search(function ($item) use ($defaultPosition) {
            return $item['position'] === $defaultPosition;
        });

        if ($hasHand === false) {
            $data[$slot->id] = [
                'item_id' => $slot->item->id,
                'equipped' => true,
                'position' => $defaultPosition,
            ];
        } else {
            $data[$slot->id] = [
                'item_id' => $slot->item->id,
                'equipped' => true,
                'position' => $oppositePosition,
            ];
        }

        return $data;
    }

    /**
     * Add the slot's equip data at the armour position.
     *
     * @param SetSlot $slot
     * @param array $data
     * @param string $position
     * @return array
     */
    protected function setArmourEquipData(SetSlot $slot, array $data, string $position): array
    {
        $data[$slot->id] = [
            'item_id' => $slot->item->id,
            'equipped' => true,
            'position' => $position,
        ];

        return $data;
    }
}
