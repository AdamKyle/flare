import { match } from 'ts-pattern';

import { CharacterInventoryApiUrls } from '../../api/enums/character-inventory-api-urls';
import { SetItemAction } from '../enums/set-item-action';

export const resolveSetItemActionUrl = (
  action: SetItemAction
): CharacterInventoryApiUrls => {
  return match(action)
    .with(
      SetItemAction.SELL_SELECTED,
      () => CharacterInventoryApiUrls.CHARACTER_SET_SELL_SELECTED
    )
    .with(
      SetItemAction.DISENCHANT_SELECTED,
      () => CharacterInventoryApiUrls.CHARACTER_SET_DISENCHANT_SELECTED
    )
    .with(
      SetItemAction.DESTROY_SELECTED,
      () => CharacterInventoryApiUrls.CHARACTER_SET_DESTROY_SELECTED
    )
    .with(
      SetItemAction.SELL_ALL,
      () => CharacterInventoryApiUrls.CHARACTER_SET_SELL_ALL
    )
    .with(
      SetItemAction.DISENCHANT_ALL,
      () => CharacterInventoryApiUrls.CHARACTER_SET_DISENCHANT_ALL
    )
    .with(
      SetItemAction.DESTROY_ALL,
      () => CharacterInventoryApiUrls.CHARACTER_SET_DESTROY_ALL
    )
    .exhaustive();
};

export const isSelectedSetItemAction = (action: SetItemAction): boolean => {
  return (
    action === SetItemAction.SELL_SELECTED ||
    action === SetItemAction.DISENCHANT_SELECTED ||
    action === SetItemAction.DESTROY_SELECTED
  );
};
