<?php

namespace App\Game\Core\Items\Values;

use App\Flare\Models\Item;

enum BulkItemAction: string
{
    case SELL = 'sell';
    case DESTROY = 'destroy';
    case DISENCHANT = 'disenchant';

    /**
     * Return the Item types this action never touches in the backpack.
     *
     * @return array
     */
    public function protectedTypes(): array
    {
        return match ($this) {
            self::SELL => [ItemCatalogType::ALCHEMY->value, $this->gemType(), ItemCatalogType::QUEST->value, ItemCatalogType::ARTIFACT->value, ItemCatalogType::TRINKET->value],
            self::DESTROY => [ItemCatalogType::ALCHEMY->value, $this->gemType(), ItemCatalogType::QUEST->value, ItemCatalogType::ARTIFACT->value],
            self::DISENCHANT => [ItemCatalogType::ALCHEMY->value, ItemCatalogType::QUEST->value, ItemCatalogType::ARTIFACT->value, ItemCatalogType::TRINKET->value],
        };
    }

    /**
     * Return the Item types this action never touches in an Inventory Set.
     *
     * @return array
     */
    public function protectedSetTypes(): array
    {
        if ($this === self::DISENCHANT) {
            return [...$this->protectedTypes(), $this->gemType()];
        }

        return $this->protectedTypes();
    }

    /**
     * Determine whether this action may act on the Item in a backpack slot.
     *
     * @param Item $item
     * @param bool $equipped
     * @return bool
     */
    public function allowsItem(Item $item, bool $equipped): bool
    {
        if ($equipped) {
            return false;
        }

        if (in_array($item->type, $this->protectedTypes(), true)) {
            return false;
        }

        if ($this !== self::DISENCHANT) {
            return true;
        }

        return ! is_null($item->item_prefix_id) || ! is_null($item->item_suffix_id);
    }

    /**
     * Return the gem Item type, which has no catalog case.
     *
     * @return string
     */
    private function gemType(): string
    {
        return 'gem';
    }
}
