import ItemColorFieldsDefinition from './item-color-fields-definition';
import { ItemKind } from '../../../../../reusable-components/item/enums/item-kind';
import { resolveItemKind } from '../../../../../reusable-components/item/utils/resolve-item-kind';

const ITEM_KIND_TEXT_COLOR_CLASSES: Record<ItemKind, string> = {
  [ItemKind.COSMIC]: 'cosmic-item',
  [ItemKind.MYTHIC]: 'mythic',
  [ItemKind.UNIQUE]: 'unique-item',
  [ItemKind.HOLY]: 'holy-item',
  [ItemKind.AFFIX_ONE]: 'one-enchant',
  [ItemKind.AFFIX_TWO]: 'two-enchant',
  [ItemKind.TRINKET]: 'trinket',
  [ItemKind.ARTIFACT]: 'artifact',
  [ItemKind.QUEST]: 'quest-item',
  [ItemKind.CURRENCY_CACHE]: 'currency-cache-item',
  [ItemKind.USABLE]: 'usable-item',
  [ItemKind.DEFAULT]: 'regular-item',
};

export const itemKindTextColor = (itemKind: ItemKind): string =>
  ITEM_KIND_TEXT_COLOR_CLASSES[itemKind];

export const planeTextItemColors = (item: ItemColorFieldsDefinition): string =>
  itemKindTextColor(resolveItemKind(item));
