import clsx from 'clsx';
import React, { ChangeEvent, ReactNode } from 'react';

import ItemStatusChip from './item-status-chip';
import ReadOnlyItemCard from './read-only-item-card';
import GenericItemComponentProps from './types/generic-item-component-props';
import { isQuestItem } from './utils/is-quest-item';
import { EquippableItemWithBase } from '../../../../api-definitions/items/equippable-item-definitions/base-equippable-item-definition';
import BaseQuestItemDefinition from '../../../../api-definitions/items/quest-item-definitions/base-quest-item-definition';
import VariantCard from '../../../../reusable-components/cards/variant-card';
import { resolveItemCardVariant } from '../../../../reusable-components/item/utils/resolve-item-card-variant';
import { InventoryItemTypes } from '../../../character-sheet/partials/character-inventory/enums/inventory-item-types';

const GenericItem = ({
  item,
  on_click,
  is_selected,
  on_item_selected,
  is_selection_disabled,
  is_selectable = true,
  quest_item_ownership_state: questItemOwnershipState,
  selection_status: selectionStatus = null,
}: GenericItemComponentProps): ReactNode => {
  const checkboxId = 'select-' + item.slot_id;
  const detailsId = 'item-details-' + item.slot_id;

  const handleViewItem = () => {
    if (!on_click) {
      return;
    }

    on_click(item);
  };

  const handleSelectedChange = (event: ChangeEvent<HTMLInputElement>) => {
    on_item_selected?.(item.slot_id, event.target.checked);
  };

  const getAttack = (equippableItem: EquippableItemWithBase): number =>
    equippableItem.raw_damage ?? equippableItem.base_damage ?? 0;

  const getAc = (equippableItem: EquippableItemWithBase): number =>
    equippableItem.raw_ac ?? equippableItem.base_ac ?? 0;

  const renderSocketAmount = (
    equippableItem: EquippableItemWithBase
  ): ReactNode => {
    if (equippableItem.socket_amount <= 0) {
      return null;
    }

    return (
      <>
        {' '}
        |{' '}
        <span>
          <strong>Sockets</strong>: {equippableItem.socket_amount}
        </span>
      </>
    );
  };

  const renderEquippableDetails = (
    equippableItem: EquippableItemWithBase
  ): ReactNode => {
    return (
      <>
        <span>
          <strong>Type</strong>: {equippableItem.type}
        </span>{' '}
        |{' '}
        <span>
          <strong>Damage</strong>: {getAttack(equippableItem)}
        </span>{' '}
        |{' '}
        <span>
          <strong>AC</strong>: {getAc(equippableItem)}
        </span>
        {renderSocketAmount(equippableItem)}
      </>
    );
  };

  const renderCheckbox = () => {
    if (item.type === InventoryItemTypes.QUEST || !is_selectable) {
      return null;
    }

    return (
      <div className="mt-6 self-start">
        <input
          id={checkboxId}
          type="checkbox"
          checked={!!is_selected}
          onChange={handleSelectedChange}
          className="accent-danube-600 dark:accent-danube-500 focus-visible:ring-danube-500 dark:focus-visible:ring-danube-400 h-6 w-6 shrink-0 rounded-md border-2 border-gray-700 focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-white focus-visible:outline-none dark:border-gray-300 dark:focus-visible:ring-offset-gray-900"
          aria-describedby={detailsId}
          disabled={is_selection_disabled}
        />
        <label htmlFor={checkboxId} className="sr-only">
          Select {item.name}
        </label>
      </div>
    );
  };

  const renderSelectionStatus = (): ReactNode => {
    if (selectionStatus === null) {
      return null;
    }

    return <ItemStatusChip status={selectionStatus} />;
  };

  const renderQuestItemCard = (
    questItem: BaseQuestItemDefinition
  ): ReactNode => (
    <ReadOnlyItemCard
      item_id={questItem.item_id}
      name={questItem.name}
      description={questItem.description}
      effect={questItem.effect}
      usable={questItem.usable}
      ownership_state={questItemOwnershipState}
      on_click={handleViewItem}
    />
  );

  if (isQuestItem(item)) {
    return (
      <div className="grid grid-cols-1 items-start gap-3">
        {renderQuestItemCard(item)}
      </div>
    );
  }

  return (
    <div
      className={clsx(
        'grid items-start gap-3',
        is_selectable ? 'grid-cols-[auto_1fr]' : 'grid-cols-1'
      )}
    >
      {renderCheckbox()}

      <VariantCard
        variant={resolveItemCardVariant(item)}
        aria_label={item.name}
        aria_describedby={detailsId}
        on_click={handleViewItem}
      >
        <i
          className="ra ra-bone-knife text-2xl text-gray-800 dark:text-gray-400"
          aria-hidden="true"
        />
        <div>
          <div className="text-lg font-semibold">{item.name}</div>
          {renderSelectionStatus()}
          <p className="my-2 whitespace-pre-line">{item.description}</p>
          <div id={detailsId} className="text-sm">
            {renderEquippableDetails(item)}
          </div>
        </div>
      </VariantCard>
    </div>
  );
};

export default GenericItem;
