import React, { ReactNode } from 'react';

import MapPlayersListItemProps from './types/map-players-list-item-props';
import { PresenceStatus } from '../../../../../reusable-components/presence/enums/presence-status';
import PresenceBadge from '../../../../../reusable-components/presence/presence-badge';
import PresenceDot from '../../../../../reusable-components/presence/presence-dot';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { CardVariant } from 'ui/cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from 'ui/cards/styles/variant-card/variant-styles';
import VariantCard from 'ui/cards/variant-card';

const MapPlayersListItem = ({ player }: MapPlayersListItemProps): ReactNode => {
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.PLAYER);
  const presenceStatus = player.is_idle
    ? PresenceStatus.IDLE
    : PresenceStatus.ONLINE;

  return (
    <li>
      <VariantCard variant={CardVariant.PLAYER} aria_label={player.name}>
        <div className="flex min-w-0 flex-1 flex-col gap-1">
          <span className="flex min-w-0 items-center gap-2 text-sm font-semibold wrap-anywhere">
            <PresenceDot status={presenceStatus} />
            {player.name}
            <PresenceBadge status={presenceStatus} />
          </span>
          <div
            className={`flex flex-col gap-0.5 text-xs ${secondaryTextStyles}`}
          >
            <span>Level {formatNumberWithCommas(player.level)}</span>
            <span>
              X {player.x_position}, Y {player.y_position}
            </span>
          </div>
        </div>
      </VariantCard>
    </li>
  );
};

export default MapPlayersListItem;
