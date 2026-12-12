import { match } from 'ts-pattern';

import { InventoryItemTypes } from '../../../components/character-sheet/partials/character-inventory/enums/inventory-item-types';
import ItemColorFieldsDefinition from '../../../components/character-sheet/partials/character-inventory/styles/item-color-fields-definition';
import { ItemKind } from '../enums/item-kind';

export const resolveItemKind = (item: ItemColorFieldsDefinition): ItemKind =>
  match(item)
    .with({ is_cosmic: true }, () => ItemKind.COSMIC)
    .with({ is_mythic: true }, () => ItemKind.MYTHIC)
    .with({ is_unique: true }, () => ItemKind.UNIQUE)
    .when(
      (item) => item.holy_stacks_applied > 0,
      () => ItemKind.HOLY
    )
    .with({ affix_count: 1 }, () => ItemKind.AFFIX_ONE)
    .with({ affix_count: 2 }, () => ItemKind.AFFIX_TWO)
    .with({ type: InventoryItemTypes.TRINKET }, () => ItemKind.TRINKET)
    .with({ type: InventoryItemTypes.ARTIFACT }, () => ItemKind.ARTIFACT)
    .with({ type: InventoryItemTypes.QUEST }, () => ItemKind.QUEST)
    .when(
      (item) => item.currency_cache_type != null,
      () => ItemKind.CURRENCY_CACHE
    )
    .when(
      (item) =>
        item.usable || (item.holy_level ?? 0) > 0 || item.damages_kingdoms,
      () => ItemKind.USABLE
    )
    .otherwise(() => ItemKind.DEFAULT);
