import React, { ReactNode } from 'react';

import { CardVariant } from '../../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../../cards/variant-card';
import { isPositiveShowNumber } from '../../utils/show-detail-value';
import UnitCardProps from '../types/unit-card-props';

const UnitCard = ({
  unit_id: unitId,
  name,
  required_level: requiredLevel,
  attack,
  defence,
  on_open_unit: onOpenUnit,
}: UnitCardProps): ReactNode => {
  const handleOpenUnit = onOpenUnit ? () => onOpenUnit(unitId) : undefined;
  const ariaLabel = onOpenUnit ? `Open Unit details for ${name}` : name;

  return (
    <VariantCard
      variant={CardVariant.UNIT}
      aria_label={ariaLabel}
      on_click={handleOpenUnit}
    >
      <i className="ra ra-crossed-swords text-2xl" aria-hidden="true" />
      <span className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        <span
          className={`flex flex-col gap-0.5 text-xs ${secondaryTextVariantStyles(CardVariant.UNIT)}`}
        >
          {isPositiveShowNumber(attack) && <span>Attack: {attack}</span>}
          {isPositiveShowNumber(defence) && <span>Defence: {defence}</span>}
          {isPositiveShowNumber(requiredLevel) && (
            <span>Required Building Level: {requiredLevel}</span>
          )}
        </span>
      </span>
    </VariantCard>
  );
};

export default UnitCard;
