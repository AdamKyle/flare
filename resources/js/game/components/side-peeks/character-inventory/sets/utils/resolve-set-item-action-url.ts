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
    .exhaustive();
};
