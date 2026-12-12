import { resolveItemKind } from './resolve-item-kind';
import { BaseItemDetails } from '../../../api-definitions/items/base-item-details';
import { CardVariant } from '../../cards/enums/variant-card-variant';
import { ItemKind } from '../enums/item-kind';

const ITEM_KIND_CARD_VARIANTS: Record<ItemKind, CardVariant> = {
  [ItemKind.COSMIC]: CardVariant.ITEM_COSMIC,
  [ItemKind.MYTHIC]: CardVariant.ITEM_MYTHIC,
  [ItemKind.UNIQUE]: CardVariant.ITEM_UNIQUE,
  [ItemKind.HOLY]: CardVariant.ITEM_HOLY,
  [ItemKind.AFFIX_ONE]: CardVariant.ITEM_AFFIX_ONE,
  [ItemKind.AFFIX_TWO]: CardVariant.ITEM_AFFIX_TWO,
  [ItemKind.TRINKET]: CardVariant.ITEM_TRINKET,
  [ItemKind.ARTIFACT]: CardVariant.ITEM_ARTIFACT,
  [ItemKind.QUEST]: CardVariant.ITEM_QUEST,
  [ItemKind.CURRENCY_CACHE]: CardVariant.ITEM_CURRENCY_CACHE,
  [ItemKind.USABLE]: CardVariant.ITEM_USABLE,
  [ItemKind.DEFAULT]: CardVariant.ITEM_DEFAULT,
};

export const resolveItemCardVariant = (item: BaseItemDetails): CardVariant =>
  ITEM_KIND_CARD_VARIANTS[resolveItemKind(item)];
