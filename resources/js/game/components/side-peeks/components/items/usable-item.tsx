import React from 'react';

import UsableItemProps from './types/usable-item-props';
import UsableItemCardContent from './usable-item-card-content';
import VariantCard from '../../../../reusable-components/cards/variant-card';
import { resolveItemCardVariant } from '../../../../reusable-components/item/utils/resolve-item-card-variant';

const UsableItem = ({ item, on_click }: UsableItemProps) => {
  const detailsId = 'usable-item-details-' + item.item_id;

  const handleClickItem = () => {
    on_click(item.item_id);
  };

  return (
    <VariantCard
      variant={resolveItemCardVariant(item)}
      aria_label={item.name}
      aria_describedby={detailsId}
      on_click={handleClickItem}
    >
      <UsableItemCardContent item={item} details_id={detailsId} />
    </VariantCard>
  );
};

export default UsableItem;
