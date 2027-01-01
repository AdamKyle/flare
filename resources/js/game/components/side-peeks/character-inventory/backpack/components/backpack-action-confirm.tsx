import React, { ReactNode, useId } from 'react';

import BackpackActionConfirmProps from './types/backpack-action-confirm-props';
import SetChoices from '../../sets/set-choices';
import { SelectedEquippableItemsOptions } from '../enums/selected-equippable-items-options';
import { resolveBulkActionAllowed } from '../utils/resolve-bulk-action-allowed';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const ACTION_VERBS: Record<SelectedEquippableItemsOptions, string> = {
  [SelectedEquippableItemsOptions.SELL]: 'Sell',
  [SelectedEquippableItemsOptions.DESTROY]: 'Destroy',
  [SelectedEquippableItemsOptions.DISENCHANT]: 'Disenchant',
  [SelectedEquippableItemsOptions.EQUIP]: 'Equip',
  [SelectedEquippableItemsOptions.MOVE]: 'Move',
};

const ACTION_DESCRIPTIONS: Record<SelectedEquippableItemsOptions, string> = {
  [SelectedEquippableItemsOptions.SELL]:
    'Each item sells for its value in gold, minus 5% tax.',
  [SelectedEquippableItemsOptions.DESTROY]:
    'Destroyed items are gone for good.',
  [SelectedEquippableItemsOptions.DISENCHANT]:
    'You get Gold Dust and Disenchanting XP for each item.',
  [SelectedEquippableItemsOptions.EQUIP]:
    'Each item goes into the first free matching slot, replacing what is there.',
  [SelectedEquippableItemsOptions.MOVE]:
    'Choose the set to move the selected items into.',
};

const BackpackActionConfirm = ({
  character_id: characterId,
  action_type: actionType,
  selected_items: selectedItems,
  has_move_target_set: hasMoveTargetSet,
  is_loading: isLoading,
  on_move_set_change: onMoveSetChange,
  on_cancel: onCancel,
  on_confirm: onConfirm,
}: BackpackActionConfirmProps): ReactNode => {
  const actedCount = selectedItems.filter(
    (item) => resolveBulkActionAllowed(item, actionType) !== false
  ).length;
  const keptCount = selectedItems.length - actedCount;
  const itemNoun = actedCount === 1 ? 'item' : 'items';
  const isMove = actionType === SelectedEquippableItemsOptions.MOVE;
  const isIrreversible =
    !isMove && actionType !== SelectedEquippableItemsOptions.EQUIP;
  const canConfirm = actedCount > 0 && (!isMove || hasMoveTargetSet);
  const verb = ACTION_VERBS[actionType];
  const description = ACTION_DESCRIPTIONS[actionType];

  const chooseSetHintId = useId();
  const confirmDescribedBy =
    isMove && !hasMoveTargetSet ? chooseSetHintId : undefined;

  const confirmVariant = isIrreversible
    ? ButtonVariant.DANGER
    : ButtonVariant.SUCCESS;

  const handleMoveSetSelectionClear = (): void => {
    onMoveSetChange(null);
  };

  const renderUndoWarning = (): ReactNode => {
    if (!isIrreversible) {
      return null;
    }

    return <p className="text-sm font-semibold">This cannot be undone.</p>;
  };

  const renderKeptCount = (): ReactNode => {
    if (keptCount === 0) {
      return null;
    }

    return (
      <p className="text-sm">
        {keptCount} selected {keptCount === 1 ? 'item stays' : 'items stay'} in
        your backpack.
      </p>
    );
  };

  const renderChooseSetHint = (): ReactNode => {
    if (hasMoveTargetSet) {
      return null;
    }

    return (
      <p id={chooseSetHintId} className="mt-2 text-sm">
        Choose a set first.
      </p>
    );
  };

  const renderSetChoices = (): ReactNode => {
    if (!isMove) {
      return null;
    }

    return (
      <div>
        <SetChoices
          character_id={characterId}
          on_set_change={onMoveSetChange}
          on_set_selection_clear={handleMoveSetSelectionClear}
          dont_show_equipped_set
          dont_show_batch_crafting_set
        />
        {renderChooseSetHint()}
      </div>
    );
  };

  return (
    <section
      aria-label={`${verb} selected items`}
      className="flex flex-col gap-3 bg-rose-100 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] text-rose-900 shadow-md dark:bg-rose-300 dark:text-rose-900"
    >
      <h3 className="flex items-center gap-2 font-bold text-rose-950 dark:text-rose-950">
        <i className="fas fa-exclamation-triangle" aria-hidden="true" />
        {verb} {actedCount} {itemNoun}?
      </h3>
      <p className="text-sm">{description}</p>
      {renderUndoWarning()}
      {renderKeptCount()}
      {renderSetChoices()}
      <div className="flex flex-col gap-2 sm:flex-row">
        <Button
          label="Cancel"
          variant={ButtonVariant.PRIMARY}
          on_click={onCancel}
          disabled={isLoading}
          additional_css="w-full sm:flex-1"
        />
        <Button
          label={`${verb} ${actedCount} ${itemNoun}`}
          variant={confirmVariant}
          on_click={onConfirm}
          disabled={isLoading || !canConfirm}
          aria_busy={isLoading}
          aria_described_by={confirmDescribedBy}
          additional_css="w-full sm:flex-1"
        />
      </div>
    </section>
  );
};

export default BackpackActionConfirm;
