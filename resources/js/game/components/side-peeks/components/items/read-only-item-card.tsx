import clsx from 'clsx';
import React, { ReactNode } from 'react';

import QuestItemOwnershipState from './enums/quest-item-ownership-state';
import ReadOnlyItemCardDensity from './enums/read-only-item-card-density';
import ReadOnlyItemCardProps from './types/read-only-item-card-props';
import { CardVariant } from '../../../../reusable-components/cards/enums/variant-card-variant';
import VariantCard from '../../../../reusable-components/cards/variant-card';

/** No ownership badge renders when ownership_state is absent; absence never implies a negative ownership claim. */
const ReadOnlyItemCard = ({
  item_id: itemId,
  name,
  description,
  effect,
  ownership_state: ownershipState,
  density = ReadOnlyItemCardDensity.DEFAULT,
  on_click: onClick,
}: ReadOnlyItemCardProps): ReactNode => {
  const detailsId = 'read-only-item-details-' + itemId;
  const isCompact = density === ReadOnlyItemCardDensity.COMPACT;

  const nameClassName = isCompact
    ? 'text-sm font-semibold'
    : 'text-lg font-semibold';

  const descriptionClassName = isCompact ? 'mt-1 text-xs' : 'my-2';

  const detailsClassName = isCompact ? 'mt-1 text-xs' : 'text-sm';

  const contentClassName = clsx(isCompact && 'min-w-0 flex-1');

  const cardVariant = isCompact
    ? CardVariant.QUEST_ITEM
    : CardVariant.ITEM_QUEST;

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
        className="ra ra-bone-knife text-2xl text-gray-800 dark:text-gray-400"
        aria-hidden="true"
      />
      <div className={contentClassName}>
        <div className={nameClassName}>{name}</div>
        <p className={descriptionClassName}>{description}</p>
        <div id={detailsId} className={detailsClassName}>
          {renderEffect()}
        </div>
        {renderOwnershipState()}
      </div>
    </>
  );

  return (
    <VariantCard
      variant={cardVariant}
      aria_label={name}
      aria_describedby={detailsId}
      on_click={handleOpenItem}
    >
      {cardContent}
    </VariantCard>
  );
};

export default ReadOnlyItemCard;
