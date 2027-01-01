import { EquippableItemWithBase } from '../../../../../api-definitions/items/equippable-item-definitions/base-equippable-item-definition';
import { SelectedEquippableItemsOptions } from '../enums/selected-equippable-items-options';

export const resolveBulkActionAllowed = (
  item: EquippableItemWithBase,
  action: SelectedEquippableItemsOptions
): boolean | null => {
  if (action === SelectedEquippableItemsOptions.SELL) {
    return item.can_sell;
  }

  if (action === SelectedEquippableItemsOptions.DESTROY) {
    return item.can_destroy;
  }

  if (action === SelectedEquippableItemsOptions.DISENCHANT) {
    return item.can_disenchant;
  }

  return null;
};
