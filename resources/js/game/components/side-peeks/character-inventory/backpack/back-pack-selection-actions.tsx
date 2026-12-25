import clsx from 'clsx';
import React from 'react';

import { SelectedEquippableItemsOptions } from './enums/selected-equippable-items-options';
import BackPackSelectionActionsProps from './types/back-pack-selection-actions-props';
import {
  dangerConfirmHeadingStyles,
  dangerConfirmTextStyles,
} from '../components/styles/danger-confirm-styles';
import SetChoices from '../sets/set-choices';

import ActionBox from 'ui/action-boxes/action-box';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';

const BackPackSelectionActions = ({
  character_id,
  on_submit_action,
  on_action_bar_close,
  on_move_set_change,
  action_type,
  has_move_target_set,
  is_loading,
}: BackPackSelectionActionsProps) => {
  const handleMoveSetSelectionClear = (): void => {
    on_move_set_change(null);
  };

  const renderChooseSetHint = () => {
    if (has_move_target_set) {
      return null;
    }

    return (
      <p role="status" className={clsx('mt-2', dangerConfirmTextStyles)}>
        Choose a set first.
      </p>
    );
  };

  const renderEquipSelected = () => {
    if (action_type !== SelectedEquippableItemsOptions.EQUIP) {
      return null;
    }

    return (
      <>
        <h4 className={dangerConfirmHeadingStyles}>
          Equip the selected items?
        </h4>
        <p className={dangerConfirmTextStyles}>
          Each selected item goes into the first free matching slot, replacing
          what is there. Items that break the equip rules stop the equipping.
        </p>
      </>
    );
  };

  const renderMoveSelected = () => {
    if (action_type !== SelectedEquippableItemsOptions.MOVE) {
      return null;
    }

    return (
      <>
        <h4 className={dangerConfirmHeadingStyles}>
          Move the selected items to a set
        </h4>
        <p className={clsx('mb-2', dangerConfirmTextStyles)}>
          Choose the set to move the selected items into.
        </p>
        <div>
          <SetChoices
            character_id={character_id}
            on_set_change={on_move_set_change}
            on_set_selection_clear={handleMoveSetSelectionClear}
            dont_show_equipped_set
            dont_show_batch_crafting_set
          />
          {renderChooseSetHint()}
        </div>
      </>
    );
  };

  const renderSellAllAction = () => {
    if (action_type !== SelectedEquippableItemsOptions.SELL) {
      return null;
    }

    return (
      <>
        <h4 className="mb-2 font-bold text-rose-950 dark:text-rose-800">
          Are you sure?
        </h4>
        <p className="text-rose-800 dark:text-rose-700">
          All items you have selected will be sold. If an items value would go
          above two billion gold, it will be capped at two billion gold. There
          is a 5% tax applied to the sale of all selected items. You cannot undo
          this action.
        </p>
      </>
    );
  };

  const renderDestroyAll = () => {
    if (action_type !== SelectedEquippableItemsOptions.DESTROY) {
      return null;
    }

    return (
      <>
        <h4 className="mb-2 font-bold text-rose-950 dark:text-rose-800">
          Are you sure?
        </h4>
        <p className="text-rose-800 dark:text-rose-700">
          All selected items will be destroyed. You cannot undo this action.
        </p>
      </>
    );
  };

  const renderDisenchantAll = () => {
    if (action_type !== SelectedEquippableItemsOptions.DISENCHANT) {
      return null;
    }

    return (
      <>
        <h4 className="mb-2 font-bold text-rose-950 dark:text-rose-800">
          Are you sure?
        </h4>
        <p className="text-rose-800 dark:text-rose-700">
          All selected items will be disenchanted. You will gain Gold Dust for
          each item and gain XP in Disenchanting Skill. The more you level this
          skill by disenchanting useless items, the more Gold Dust you will
          gain.
        </p>
      </>
    );
  };

  return (
    <ActionBox
      variant={ActionBoxVariant.DANGER}
      on_submit={on_submit_action}
      on_close={on_action_bar_close}
      additional_css={'my-4'}
      is_loading={is_loading}
    >
      {renderSellAllAction()}
      {renderDestroyAll()}
      {renderDisenchantAll()}
      {renderEquipSelected()}
      {renderMoveSelected()}
    </ActionBox>
  );
};

export default BackPackSelectionActions;
