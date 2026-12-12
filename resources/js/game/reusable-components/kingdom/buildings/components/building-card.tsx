import React, { ReactNode } from 'react';

import { CardVariant } from '../../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../../cards/variant-card';
import { isPositiveShowNumber } from '../../utils/show-detail-value';
import BuildingCardProps from '../types/building-card-props';

const BuildingCard = ({
  building_id: buildingId,
  name,
  required_level: requiredLevel,
  description,
  on_open_building: onOpenBuilding,
}: BuildingCardProps): ReactNode => {
  const handleOpenBuilding = onOpenBuilding
    ? () => onOpenBuilding(buildingId)
    : undefined;
  const ariaLabel = onOpenBuilding ? `Open Building details for ${name}` : name;
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.BUILDING);

  const hasDescription = typeof description === 'string' && description !== '';
  const hasRequiredLevel = isPositiveShowNumber(requiredLevel);

  const renderDescription = (): ReactNode => {
    if (!hasDescription) {
      return null;
    }

    return (
      <span className={`text-xs ${secondaryTextStyles}`}>{description}</span>
    );
  };

  const renderRequiredLevel = (): ReactNode => {
    if (!hasRequiredLevel) {
      return null;
    }

    return (
      <span className={`text-xs ${secondaryTextStyles}`}>
        Required Building Level: {requiredLevel}
      </span>
    );
  };

  return (
    <VariantCard
      variant={CardVariant.BUILDING}
      aria_label={ariaLabel}
      on_click={handleOpenBuilding}
    >
      <i className="ra ra-tower text-2xl" aria-hidden="true" />
      <span className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        {renderDescription()}
        {renderRequiredLevel()}
      </span>
    </VariantCard>
  );
};

export default BuildingCard;
