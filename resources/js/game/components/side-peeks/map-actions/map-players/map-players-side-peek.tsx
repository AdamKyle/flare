import React, { ReactNode } from 'react';

import MapPlayersSidePeekProps from './types/map-players-side-peek-props';

const MapPlayersSidePeek = ({
  map_name: mapName,
}: MapPlayersSidePeekProps): ReactNode => (
  <p className="px-4 py-4 text-gray-700 sm:px-5 dark:text-gray-300">
    Players currently on {mapName}.
  </p>
);

export default MapPlayersSidePeek;
