import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import MapPopulationBadgeProps from './types/map-population-badge-props';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';

const MapPopulationBadge = ({
  map_name: mapName,
  online_count: onlineCount,
  loading,
  error_message: errorMessage,
  on_open_map_players: onOpenMapPlayers,
}: MapPopulationBadgeProps): ReactNode => {
  if (loading) {
    return (
      <p
        role="status"
        className="my-2 p-2 text-center text-gray-700 dark:text-gray-400"
      >
        Loading who is online on {mapName}...
      </p>
    );
  }

  if (errorMessage !== null) {
    return <ApiErrorAlert apiError={errorMessage} />;
  }

  return (
    <p className="my-2 p-2 text-center">
      <LinkButton
        label={`Players on this map: ${formatNumberWithCommas(onlineCount)}`}
        variant={ButtonVariant.PRIMARY}
        on_click={onOpenMapPlayers}
      />
    </p>
  );
};

export default MapPopulationBadge;
