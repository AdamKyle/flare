import { match } from 'ts-pattern';

import { SetItemAction } from '../enums/set-item-action';

export const resolveSetItemActionWarning = (action: SetItemAction): string => {
  return match(action)
    .with(
      SetItemAction.SELL_SELECTED,
      () =>
        'The selected items will be sold for gold, with a 5% tax on each sale. You cannot undo this action.'
    )
    .with(
      SetItemAction.DISENCHANT_SELECTED,
      () =>
        'The selected items with enchantments will be disenchanted for Gold Dust. You cannot undo this action.'
    )
    .with(
      SetItemAction.DESTROY_SELECTED,
      () => 'The selected items will be destroyed. You cannot undo this action.'
    )
    .with(
      SetItemAction.SELL_ALL,
      () =>
        'Every item in this set will be sold for gold, with a 5% tax on each sale. You cannot undo this action.'
    )
    .with(
      SetItemAction.DISENCHANT_ALL,
      () =>
        'Every item with enchantments in this set will be disenchanted for Gold Dust. You cannot undo this action.'
    )
    .with(
      SetItemAction.DESTROY_ALL,
      () =>
        'Every item in this set will be destroyed. You cannot undo this action.'
    )
    .exhaustive();
};
