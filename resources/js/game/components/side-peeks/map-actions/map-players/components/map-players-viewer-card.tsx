import React, { ReactNode } from 'react';

import MapPlayersViewerCardProps from './types/map-players-viewer-card-props';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { CardVariant } from 'ui/cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from 'ui/cards/styles/variant-card/variant-styles';
import VariantCard from 'ui/cards/variant-card';

const MapPlayersViewerCard = ({
  name,
  level,
  x_position: xPosition,
  y_position: yPosition,
}: MapPlayersViewerCardProps): ReactNode => {
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.PLAYER);

  const hasKnownPosition = xPosition !== 0 && yPosition !== 0;

  const renderPosition = () => {
    if (!hasKnownPosition) {
      return null;
    }

    return (
      <span>
        X {xPosition}, Y {yPosition}
      </span>
    );
  };

  return (
    <VariantCard variant={CardVariant.PLAYER} aria_label={`${name} (you)`}>
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        <div className={`flex flex-col gap-0.5 text-xs ${secondaryTextStyles}`}>
          <span>Level {formatNumberWithCommas(level)}</span>
          {renderPosition()}
        </div>
      </div>
    </VariantCard>
  );
};

export default MapPlayersViewerCard;
