import React, { ReactNode } from 'react';

import MapPlayerCardStats from './map-player-card-stats';
import MapPlayersListItemProps from './types/map-players-list-item-props';
import { CardVariant } from '../../../../../reusable-components/cards/enums/variant-card-variant';
import VariantCard from '../../../../../reusable-components/cards/variant-card';
import PresenceBadge from '../../../../../reusable-components/presence/presence-badge';
import PresenceDot from '../../../../../reusable-components/presence/presence-dot';
import { resolvePresenceStatus } from '../../../../../reusable-components/presence/utils/resolve-presence-status';

const MapPlayersListItem = ({ player }: MapPlayersListItemProps): ReactNode => {
  const presenceStatus = resolvePresenceStatus(player.is_idle);

  return (
    <li>
      <VariantCard variant={CardVariant.PLAYER} aria_label={player.name}>
        <div className="flex min-w-0 flex-1 flex-col gap-1">
          <span className="flex min-w-0 items-center gap-2 text-sm font-semibold wrap-anywhere">
            <PresenceDot status={presenceStatus} is_on_light_surface />
            {player.name}
            <PresenceBadge status={presenceStatus} is_on_light_surface />
          </span>
          <MapPlayerCardStats
            level={player.level}
            x_position={player.x_position}
            y_position={player.y_position}
            show_position
          />
        </div>
      </VariantCard>
    </li>
  );
};

export default MapPlayersListItem;
