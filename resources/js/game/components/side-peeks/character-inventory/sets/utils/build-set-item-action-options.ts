import SetOptionDefinition from '../definitions/set-options-definition';
import { SetItemAction } from '../enums/set-item-action';

import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

export const buildSetItemActionOptions = (
  selectedSet: SetOptionDefinition,
  hasSelectedItems: boolean
): DropdownItem[] => {
  if (!hasSelectedItems || selectedSet.equipped) {
    return [];
  }

  return [
    { label: 'Sell Selected', value: SetItemAction.SELL_SELECTED },
    { label: 'Disenchant Selected', value: SetItemAction.DISENCHANT_SELECTED },
  ];
};

export const resolveSetItemAction = (
  value: DropdownItem['value']
): SetItemAction | null => {
  const action = Object.values(SetItemAction).find(
    (setItemAction) => setItemAction === value
  );

  return action ?? null;
};
