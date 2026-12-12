import React, { ReactNode } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import ClassPrerequisiteCardProps from '../types/class-prerequisite-card-props';

const ClassPrerequisiteCard = ({
  id,
  name,
  required_level: requiredLevel,
  current_level: currentLevel,
  is_met: isMet,
  on_click: onClick,
}: ClassPrerequisiteCardProps): ReactNode => {
  const secondaryTextStyles = secondaryTextVariantStyles(
    CardVariant.CLASS_PREREQUISITE
  );

  const ariaLabel = onClick ? `View ${name} Class` : name;

  const handleOpenClass = onClick ? () => onClick(id) : undefined;

  return (
    <VariantCard
      variant={CardVariant.CLASS_PREREQUISITE}
      aria_label={ariaLabel}
      on_click={handleOpenClass}
    >
      <div className="flex min-w-0 flex-1 flex-col gap-0.5">
        <span className="truncate font-semibold">{name}</span>
        <span className={`text-xs ${secondaryTextStyles}`}>
          Requires Level {requiredLevel}
          {typeof currentLevel === 'number' &&
            ` · Current Level ${currentLevel}`}
          {typeof isMet === 'boolean' &&
            (isMet ? ' · Requirement met' : ' · Requirement not met')}
        </span>
      </div>
    </VariantCard>
  );
};

export default ClassPrerequisiteCard;
