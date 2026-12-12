import React, { ReactNode } from 'react';

import MapPlayerCardStats from './map-player-card-stats';
import MapPlayersViewerCardProps from './types/map-players-viewer-card-props';
import { CardVariant } from '../../../../../reusable-components/cards/enums/variant-card-variant';
import VariantCard from '../../../../../reusable-components/cards/variant-card';

const MapPlayersViewerCard = ({
  name,
  level,
  x_position,
  y_position,
}: MapPlayersViewerCardProps): ReactNode => {
  const hasKnownPosition = x_position !== 0 && y_position !== 0;

  return (
    <VariantCard variant={CardVariant.PLAYER} aria_label={`${name} (you)`}>
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold wrap-anywhere">{name}</span>
        <MapPlayerCardStats
          level={level}
          x_position={x_position}
          y_position={y_position}
          show_position={hasKnownPosition}
        />
      </div>
    </VariantCard>
  );
};

export default MapPlayersViewerCard;
