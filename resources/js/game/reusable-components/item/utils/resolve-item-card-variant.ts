import { match } from 'ts-pattern';

import { BaseItemDetails } from '../../../api-definitions/items/base-item-details';
import { InventoryItemTypes } from '../../../components/character-sheet/partials/character-inventory/enums/inventory-item-types';
import { CardVariant } from '../../cards/enums/variant-card-variant';

export const resolveItemCardVariant = (item: BaseItemDetails): CardVariant =>
  match(item)
    .with({ is_cosmic: true }, () => CardVariant.ITEM_COSMIC)
    .with({ is_mythic: true }, () => CardVariant.ITEM_MYTHIC)
    .with({ is_unique: true }, () => CardVariant.ITEM_UNIQUE)
    .when(
      (item) => item.holy_stacks_applied > 0,
      () => CardVariant.ITEM_HOLY
    )
    .with({ affix_count: 1 }, () => CardVariant.ITEM_AFFIX_ONE)
    .with({ affix_count: 2 }, () => CardVariant.ITEM_AFFIX_TWO)
    .with({ type: InventoryItemTypes.TRINKET }, () => CardVariant.ITEM_TRINKET)
    .with(
      { type: InventoryItemTypes.ARTIFACT },
      () => CardVariant.ITEM_ARTIFACT
    )
    .with({ type: InventoryItemTypes.QUEST }, () => CardVariant.ITEM_QUEST)
    .when(
      (item) => item.currency_cache_type != null,
      () => CardVariant.ITEM_CURRENCY_CACHE
    )
    .when(
      (item) =>
        item.usable || (item.holy_level ?? 0) > 0 || item.damages_kingdoms,
      () => CardVariant.ITEM_USABLE
    )
    .otherwise(() => CardVariant.ITEM_DEFAULT);
