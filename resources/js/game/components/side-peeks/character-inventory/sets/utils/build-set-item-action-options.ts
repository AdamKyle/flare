import SetOptionDefinition from '../definitions/set-options-definition';
import { SetItemAction } from '../enums/set-item-action';

import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

const buildSelectedActionOptions = (
  isBatchCraftingSet: boolean
): DropdownItem[] => {
  const options: DropdownItem[] = [
    { label: 'Sell Selected', value: SetItemAction.SELL_SELECTED },
    { label: 'Disenchant Selected', value: SetItemAction.DISENCHANT_SELECTED },
  ];

  if (!isBatchCraftingSet) {
    return options;
  }

  return [
    ...options,
    { label: 'Destroy Selected', value: SetItemAction.DESTROY_SELECTED },
  ];
};

const buildAllActionOptions = (
  selectedSet: SetOptionDefinition
): DropdownItem[] => {
  if (!selectedSet.is_batch_crafting_set || selectedSet.current_slots === 0) {
    return [];
  }

  return [
    { label: 'Sell All', value: SetItemAction.SELL_ALL },
    { label: 'Disenchant All', value: SetItemAction.DISENCHANT_ALL },
    { label: 'Destroy All', value: SetItemAction.DESTROY_ALL },
  ];
};

export const buildSetItemActionOptions = (
  selectedSet: SetOptionDefinition,
  hasSelectedItems: boolean
): DropdownItem[] => {
  const allActionOptions = buildAllActionOptions(selectedSet);

  if (!hasSelectedItems) {
    return allActionOptions;
  }

  return [
    ...buildSelectedActionOptions(selectedSet.is_batch_crafting_set),
    ...allActionOptions,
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
