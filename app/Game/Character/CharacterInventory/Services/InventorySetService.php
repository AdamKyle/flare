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
use App\Game\Core\Items\Values\ArmourType;
use App\Game\Core\Items\Values\EquippablePositionType;
use App\Game\Core\Items\Values\ItemDefaultPosition;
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

        $this->refreshEquippability($inventorySet);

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

        $this->refreshEquippability($set);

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
                'message' => $itemName.' Has been moved to: '.$this->resolveSetName($character, $inventorySet),
            ]);
        }

        if (! $isLast) {
            return null;
        }

        $setName = $this->resolveSetName($character, $inventorySet);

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
    private function resolveSetName(Character $character, InventorySet $inventorySet): string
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

        event(new UpdateCharacterBaseDetailsEvent($character));

        event(new UpdateCharacterInventoryCountEvent($character));

        return $this->successResult([
            'message' => 'Removed '.$item->affix_name.' from '.$this->resolveSetName($character, $inventorySet).' and placed back into your inventory.',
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

        foreach ($inventorySet->slots as $slot) {
            $this->putItemFromInventorySetBackIntoCharacterInventory($character, $inventorySet, $slot->item);
        }

        $setName = $this->resolveSetName($character, $inventorySet);

        $character = $character->refresh();

        event(new UpdateCharacterBaseDetailsEvent($character));

        event(new UpdateCharacterInventoryCountEvent($character));

        return $this->successResult([
            'message' => 'Removed '.$originalInventorySetCount.' of '.$originalInventorySetCount.' items from '.$setName.'. If all items were not moved over, it is because your inventory became full.',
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

        $this->refreshEquippability($inventorySet);

        return true;
    }

    /**
     * Reload the inventory set and save whether its items can now be equipped.
     *
     * @param InventorySet $inventorySet
     * @return void
     */
    private function refreshEquippability(InventorySet $inventorySet): void
    {
        $inventorySet->refresh();

        $inventorySet->update([
            'can_be_equipped' => $this->isSetEquippable($inventorySet),
        ]);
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
        $this->unequipCurrentEquipment($character);

        $data = [];

        foreach ($inventorySet->slots as $slot) {
            $data = $this->addSlotEquipData($slot, $data);
        }

        foreach ($data as $slotId => $slotData) {
            $inventorySet->slots()->find($slotId)->update($slotData);
        }

        $inventorySet->update(['is_equipped' => true]);

        return $character->refresh();
    }

    /**
     * Add the slot's equip data at the position its item type is equipped in.
     *
     * @param SetSlot $slot
     * @param array $data
     * @return array
     */
    private function addSlotEquipData(SetSlot $slot, array $data): array
    {
        $armourPosition = ItemDefaultPosition::tryFrom($slot->item->default_position ?? '');

        if (! is_null($armourPosition)) {
            return $this->setFixedEquipData($slot, $data, $armourPosition->value);
        }

        return match (ItemType::tryFrom($slot->item->type)) {
            ItemType::BOW, ItemType::HAMMER, ItemType::STAVE => $this->setFixedEquipData($slot, $data, EquippablePositionType::LEFT_HAND->value),
            ItemType::RING => $this->setPositionEquipData($slot, $data, EquippablePositionType::RING_ONE->value, EquippablePositionType::RING_TWO->value),
            ItemType::SPELL_DAMAGE, ItemType::SPELL_HEALING => $this->setPositionEquipData($slot, $data, EquippablePositionType::SPELL_ONE->value, EquippablePositionType::SPELL_TWO->value),
            ItemType::TRINKET => $this->setFixedEquipData($slot, $data, EquippablePositionType::TRINKET->value),
            ItemType::ARTIFACT => $this->setFixedEquipData($slot, $data, EquippablePositionType::ARTIFACT->value),
            default => $this->addHandEquipData($slot, $data),
        };
    }

    /**
     * Add the slot's equip data to a free hand when its item is a weapon or shield.
     *
     * @param SetSlot $slot
     * @param array $data
     * @return array
     */
    private function addHandEquipData(SetSlot $slot, array $data): array
    {
        $type = $slot->item->type;

        if (! in_array($type, ItemType::validWeapons()) && $type !== ArmourType::SHIELD->value) {
            return $data;
        }

        return $this->setPositionEquipData($slot, $data, EquippablePositionType::LEFT_HAND->value, EquippablePositionType::RIGHT_HAND->value);
    }

    /**
     * Unequip the character's equipped inventory set, or their equipped inventory items when no set is equipped.
     *
     * @param Character $character
     * @return void
     */
    private function unequipCurrentEquipment(Character $character): void
    {
        $equippedInventorySet = $character->inventorySets()->where('is_equipped', true)->first();

        if (is_null($equippedInventorySet)) {
            $character->inventory->slots()->where('equipped', true)->update(['equipped' => false]);

            return;
        }

        $this->unEquipInventorySet($equippedInventorySet);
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

        foreach (ItemDefaultPosition::cases() as $armourPosition) {
            if (! $this->holdsAtMost($inventorySet, $armourPosition->value, 1)) {
                return false;
            }
        }

        if (! $this->holdsAtMost($inventorySet, ItemType::TRINKET->value, 1)) {
            return false;
        }

        if (! $this->holdsAtMost($inventorySet, ItemType::RING->value, 2)) {
            return false;
        }

        if (! $this->hasSpells($inventorySet)) {
            return false;
        }

        if (! $this->holdsAtMost($inventorySet, ItemType::ARTIFACT->value, 1)) {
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

        $this->unEquipInventorySet($inventorySet);

        $this->updateCharacterAttackDataCache($character);

        return $this->successResult([
            'message' => 'Unequipped '.$this->resolveSetName($character, $inventorySet).'.',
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

        $character = $this->equipInventorySet($character, $inventorySet);

        $this->updateCharacterAttackDataCache($character);

        return $this->successResult([
            'message' => $this->resolveSetName($character, $inventorySet->refresh()).' is now equipped',
        ]);
    }

    /**
     * Dispatch the attack data cache rebuild for the refreshed character.
     *
     * @param Character $character
     * @return void
     */
    private function updateCharacterAttackDataCache(Character $character): void
    {
        CharacterAttackTypesCacheBuilder::dispatch($character->refresh());
    }

    /**
     * Determine whether the inventory set holds no more items of the type than the limit.
     *
     * @param InventorySet $inventorySet
     * @param string $type
     * @param int $limit
     * @return bool
     */
    private function holdsAtMost(InventorySet $inventorySet, string $type, int $limit): bool
    {
        return $this->countOfType($inventorySet, $type) <= $limit;
    }

    /**
     * Count the items of the type in the inventory set.
     *
     * @param InventorySet $inventorySet
     * @param string $type
     * @return int
     */
    private function countOfType(InventorySet $inventorySet, string $type): int
    {
        return $inventorySet->slots->filter(function ($slot) use ($type) {
            return $slot->item->type === $type;
        })->count();
    }

    /**
     * Rename the character's inventory set when none of their other sets already has that name.
     *
     * @param Character $character
     * @param int $setId
     * @param string $setName
     * @return array
     */
    public function renameInventorySet(Character $character, int $setId, string $setName): array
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

        event(new UpdateCharacterBaseDetailsEvent($character));

        return $this->successResult([
            'message' => $this->resolveSetName($character, $inventorySet).' is now equipped (equipment has been moved to the set).',
        ]);
    }

    /**
     * Determine whether the inventory set holds one healing and one damage spell at most, or up to two spells of one kind.
     *
     * @param InventorySet $inventorySet
     * @return bool
     */
    private function hasSpells(InventorySet $inventorySet): bool
    {
        $healingSpellCount = $this->countOfType($inventorySet, ItemType::SPELL_HEALING->value);
        $damageSpellCount = $this->countOfType($inventorySet, ItemType::SPELL_DAMAGE->value);

        if ($damageSpellCount > 2) {
            return false;
        }

        if ($healingSpellCount > 2) {
            return false;
        }

        if ($healingSpellCount > 1 && $damageSpellCount >= 1) {
            return false;
        }

        if ($healingSpellCount >= 1 && $damageSpellCount > 1) {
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
    private function containsValidSpecialTypeAmount(InventorySet $inventorySet): bool
    {
        $amountOfUniques = $inventorySet->slots->filter(function ($slot) {
            return ! $slot->item->is_mythic;
        })->filter(function ($slot) {
            return ! $slot->item->is_cosmic;
        })->filter(function ($slot) {
            return $slot->item->itemPrefix?->randomly_generated || $slot->item->itemSuffix?->randomly_generated;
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
    private function setPositionEquipData(SetSlot $slot, array $data, string $defaultPosition, string $oppositePosition): array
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

            return $data;
        }

        $data[$slot->id] = [
            'item_id' => $slot->item->id,
            'equipped' => true,
            'position' => $oppositePosition,
        ];

        return $data;
    }

    /**
     * Add the slot's equip data at the given position.
     *
     * @param SetSlot $slot
     * @param array $data
     * @param string $position
     * @return array
     */
    private function setFixedEquipData(SetSlot $slot, array $data, string $position): array
    {
        $data[$slot->id] = [
            'item_id' => $slot->item->id,
            'equipped' => true,
            'position' => $position,
        ];

        return $data;
    }
}
