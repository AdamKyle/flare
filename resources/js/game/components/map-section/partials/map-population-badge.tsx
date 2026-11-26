import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import MapPopulationBadgeProps from './types/map-population-badge-props';

import { formatNumberWithCommas } from 'game-utils/format-number';

const MapPopulationBadge = ({
  map_name: mapName,
  online_count: onlineCount,
  loading,
  error_message: errorMessage,
}: MapPopulationBadgeProps): ReactNode => {
  if (loading) {
    return (
      <p
        role="status"
        className="my-2 p-2 text-center text-gray-500 dark:text-gray-400"
      >
        Loading who is online on {mapName}...
      </p>
    );
  }

  if (errorMessage !== null) {
    return <ApiErrorAlert apiError={errorMessage} />;
  }

  return (
    <p className="my-2 p-2 text-center text-gray-700 dark:text-gray-300">
      Online on {mapName}: {formatNumberWithCommas(onlineCount)}
    </p>
  );
};

export default MapPopulationBadge;
