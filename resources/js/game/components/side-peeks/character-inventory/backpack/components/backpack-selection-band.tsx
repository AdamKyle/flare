import clsx from 'clsx';
import React, { ReactNode, useEffect, useRef } from 'react';

import BackpackSelectionBandProps from './types/backpack-selection-band-props';
import BandActionDefinition from './types/band-action-definition';
import { SelectedEquippableItemsOptions } from '../enums/selected-equippable-items-options';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const BAND_ACTIONS: BandActionDefinition[] = [
  {
    action: SelectedEquippableItemsOptions.SELL,
    label: 'Sell',
    variant: ButtonVariant.PRIMARY,
    spans_both_columns: false,
  },
  {
    action: SelectedEquippableItemsOptions.DISENCHANT,
    label: 'Disenchant',
    variant: ButtonVariant.PRIMARY,
    spans_both_columns: false,
  },
  {
    action: SelectedEquippableItemsOptions.EQUIP,
    label: 'Equip',
    variant: ButtonVariant.SUCCESS,
    spans_both_columns: false,
  },
  {
    action: SelectedEquippableItemsOptions.MOVE,
    label: 'Move',
    variant: ButtonVariant.PRIMARY,
    spans_both_columns: false,
  },
  {
    action: SelectedEquippableItemsOptions.DESTROY,
    label: 'Destroy',
    variant: ButtonVariant.DANGER,
    spans_both_columns: true,
  },
];

const BackpackSelectionBand = ({
  selected_count: selectedCount,
  can_equip: canEquip,
  on_clear: onClear,
  on_select_action: onSelectAction,
  focus_action: focusAction,
  on_focus_restored: onFocusRestored,
}: BackpackSelectionBandProps): ReactNode => {
  const actionsRef = useRef<HTMLDivElement>(null);
  const itemNoun = selectedCount === 1 ? 'item' : 'items';
  const visibleActions = BAND_ACTIONS.filter(
    (bandAction) =>
      canEquip || bandAction.action !== SelectedEquippableItemsOptions.EQUIP
  );
  const focusIndex = visibleActions.findIndex(
    (bandAction) => bandAction.action === focusAction
  );

  useEffect(() => {
    if (focusIndex === -1) {
      return;
    }

    const actionButton = actionsRef.current?.children.item(focusIndex);

    if (actionButton instanceof HTMLElement) {
      actionButton.focus();
    }

    onFocusRestored();
  }, [focusIndex, onFocusRestored]);

  const renderAction = (bandAction: BandActionDefinition): ReactNode => (
    <Button
      key={bandAction.action}
      label={bandAction.label}
      aria_label={`${bandAction.label} ${selectedCount} selected ${itemNoun}`}
      variant={bandAction.variant}
      on_click={() => onSelectAction(bandAction.action)}
      additional_css={clsx('w-full', {
        'col-span-2': bandAction.spans_both_columns,
      })}
    />
  );

  return (
    <section
      aria-label="Selected items"
      className="bg-danube-100 text-danube-950 flex flex-col gap-3 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-md dark:bg-gray-900 dark:text-gray-100"
    >
      <div className="flex items-center justify-between gap-2">
        <p className="font-semibold" role="status">
          <i
            className="fas fa-check-square text-danube-700 dark:text-danube-300 mr-2"
            aria-hidden="true"
          />
          {selectedCount} {itemNoun} selected
        </p>
        <button
          type="button"
          onClick={onClear}
          className="text-danube-800 focus-visible:ring-danube-500 dark:text-danube-300 dark:focus-visible:ring-danube-300 rounded text-sm font-semibold underline focus:outline-none focus-visible:ring-2"
        >
          Clear
        </button>
      </div>
      <div ref={actionsRef} className="grid grid-cols-2 gap-2">
        {visibleActions.map(renderAction)}
      </div>
    </section>
  );
};

export default BackpackSelectionBand;
