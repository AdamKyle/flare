import clsx from 'clsx';
import React, { ReactNode } from 'react';

import QuestItemOwnershipState from './enums/quest-item-ownership-state';
import ReadOnlyItemCardDensity from './enums/read-only-item-card-density';
import ReadOnlyItemCardProps from './types/read-only-item-card-props';
import { BaseItemDetails } from '../../../../api-definitions/items/base-item-details';
import { InventoryItemTypes } from '../../../character-sheet/partials/character-inventory/enums/inventory-item-types';
import {
  backpackBaseItemStyles,
  backpackBorderStyles,
  backpackButtonBackground,
  backpackFocusRingStyles,
  backpackItemTextColors,
} from '../../../character-sheet/partials/character-inventory/styles/backpack-item-styles';

import { CardVariant } from 'ui/cards/enums/variant-card-variant';
import VariantCard from 'ui/cards/variant-card';

/** No ownership badge renders when ownership_state is absent; absence never implies a negative ownership claim. */
const ReadOnlyItemCard = ({
  item_id: itemId,
  name,
  description,
  effect,
  usable,
  ownership_state: ownershipState,
  density = ReadOnlyItemCardDensity.DEFAULT,
  on_click: onClick,
}: ReadOnlyItemCardProps): ReactNode => {
  const titleId = 'read-only-item-title-' + itemId;
  const detailsId = 'read-only-item-details-' + itemId;
  const isCompact = density === ReadOnlyItemCardDensity.COMPACT;

  const styleShape: BaseItemDetails = {
    affix_count: 0,
    max_holy_stacks: 0,
    holy_stacks_applied: 0,
    holy_stacks_total_stat_increase: 0,
    is_cosmic: false,
    is_mythic: false,
    is_unique: false,
    usable,
    holy_level: null,
    damages_kingdoms: false,
    name,
    description,
    type: InventoryItemTypes.QUEST,
    cost: 0,
    item_id: itemId,
  };

  const itemColor = backpackItemTextColors(styleShape);

  const nameClassName = clsx(
    isCompact ? 'text-sm font-semibold' : 'text-lg font-semibold',
    itemColor
  );

  const descriptionClassName = clsx(
    isCompact ? 'mt-1 text-xs' : 'my-2',
    itemColor
  );

  const detailsClassName = clsx(
    isCompact ? 'mt-1 text-xs' : 'text-sm',
    itemColor
  );

  const contentClassName = clsx('text-left', isCompact && 'min-w-0 flex-1');

  const cardClassName = clsx(
    backpackBaseItemStyles(),
    backpackFocusRingStyles(styleShape),
    backpackBorderStyles(styleShape),
    backpackButtonBackground(styleShape)
  );

  const handleOpenItem = onClick ? () => onClick(itemId) : undefined;

  const renderEffect = (): ReactNode => {
    if (!effect) {
      return null;
    }

    return (
      <span>
        <strong>Effects</strong>: {effect}
      </span>
    );
  };

  const renderOwnershipState = (): ReactNode => {
    if (!ownershipState) {
      return null;
    }

    if (ownershipState === QuestItemOwnershipState.HAS) {
      return (
        <span className="bg-marigold-700 text-marigold dark:bg-marigold-600 dark:text-marigold mt-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold">
          <i className="fas fa-check" aria-hidden="true" />
          Has Item
        </span>
      );
    }

    return (
      <span className="bg-marigold-200 text-marigold-900 dark:bg-marigold-900 dark:text-marigold-200 mt-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold">
        <i className="fas fa-history" aria-hidden="true" />
        Had Item
      </span>
    );
  };

  const cardContent = (
    <>
      <i
        className="ra ra-bone-knife text-2xl text-gray-800 dark:text-gray-600"
        aria-hidden="true"
      />
      <div className={contentClassName}>
        <div id={titleId} className={nameClassName}>
          {name}
        </div>
        <p className={descriptionClassName}>{description}</p>
        <div id={detailsId} className={detailsClassName}>
          {renderEffect()}
        </div>
        {renderOwnershipState()}
      </div>
    </>
  );

  if (isCompact) {
    return (
      <VariantCard
        variant={CardVariant.QUEST_ITEM}
        aria_label={name}
        aria_describedby={detailsId}
        on_click={handleOpenItem}
      >
        {cardContent}
      </VariantCard>
    );
  }

  if (!onClick) {
    return (
      <div
        className={cardClassName}
        aria-labelledby={titleId}
        aria-describedby={detailsId}
      >
        {cardContent}
      </div>
    );
  }

  return (
    <button
      type="button"
      className={cardClassName}
      onClick={handleOpenItem}
      aria-labelledby={titleId}
      aria-describedby={detailsId}
    >
      {cardContent}
    </button>
  );
};

export default ReadOnlyItemCard;
