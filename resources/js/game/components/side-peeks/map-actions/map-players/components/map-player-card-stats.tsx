import React, { ReactNode } from 'react';

import MapPlayerCardStatsProps from './types/map-player-card-stats-props';
import { CardVariant } from '../../../../../reusable-components/cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../../../../reusable-components/cards/styles/variant-card/variant-styles';

import { formatNumberWithCommas } from 'game-utils/format-number';

const MapPlayerCardStats = ({
  level,
  x_position: xPosition,
  y_position: yPosition,
  show_position: showPosition,
}: MapPlayerCardStatsProps): ReactNode => {
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.PLAYER);

  const renderPosition = () => {
    if (!showPosition) {
      return null;
    }

    return (
      <span>
        X {xPosition}, Y {yPosition}
      </span>
    );
  };

  return (
    <div className={`flex flex-col gap-0.5 text-xs ${secondaryTextStyles}`}>
      <span>Level {formatNumberWithCommas(level)}</span>
      {renderPosition()}
    </div>
  );
};

export default MapPlayerCardStats;
