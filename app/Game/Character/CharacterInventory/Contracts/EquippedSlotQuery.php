<?php

namespace App\Game\Character\CharacterInventory\Contracts;

use App\Flare\Models\Character;

interface EquippedSlotQuery
{
    /**
     * Determine whether the slot holds an Item the character has equipped, directly or through the equipped set.
     *
     * @param Character $character
     * @param int $slotId
     * @return bool
     */
    public function hasEquippedSlot(Character $character, int $slotId): bool;
}
