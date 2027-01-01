import React, { ReactNode } from 'react';

import { ItemSelectionStatus } from './enums/item-selection-status';
import ItemStatusChipProps from './types/item-status-chip-props';

const STATUS_LABELS: Record<ItemSelectionStatus, string> = {
  [ItemSelectionStatus.WILL_BE_SOLD]: 'Will be sold',
  [ItemSelectionStatus.WILL_BE_DESTROYED]: 'Will be destroyed',
  [ItemSelectionStatus.WILL_BE_DISENCHANTED]: 'Will be disenchanted',
  [ItemSelectionStatus.STAYS_IN_BACKPACK]: 'Stays in backpack',
};

const ItemStatusChip = ({ status }: ItemStatusChipProps): ReactNode => {
  if (status === ItemSelectionStatus.STAYS_IN_BACKPACK) {
    return (
      <span className="mt-1 flex items-center gap-1 text-sm font-semibold text-gray-700 dark:text-gray-700">
        <i className="fas fa-lock" aria-hidden="true" />
        {STATUS_LABELS[status]}
      </span>
    );
  }

  return (
    <span className="mt-1 block text-sm font-semibold text-rose-800 dark:text-rose-800">
      {STATUS_LABELS[status]}
    </span>
  );
};

export default ItemStatusChip;
