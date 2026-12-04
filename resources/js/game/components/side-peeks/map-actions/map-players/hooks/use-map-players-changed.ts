import { useEffect, useState } from 'react';

import UseMapPlayersChangedDefinition from './definitions/use-map-players-changed-definition';
import UseMapPlayersChangedParams from './definitions/use-map-players-changed-params';
import { useFetchMapPopulation } from '../../../../map-section/api/hooks/use-fetch-map-population';

export const useMapPlayersChanged = ({
  game_map_id: gameMapId,
}: UseMapPlayersChangedParams): UseMapPlayersChangedDefinition => {
  const { data: mapPopulation } = useFetchMapPopulation(gameMapId);
  const [baselineCount, setBaselineCount] = useState<number | null>(null);

  const onlineCount = mapPopulation?.counts[gameMapId] ?? null;
  const hasChanged =
    baselineCount !== null &&
    onlineCount !== null &&
    onlineCount !== baselineCount;

  useEffect(() => {
    if (baselineCount !== null || onlineCount === null) {
      return;
    }

    setBaselineCount(onlineCount);
  }, [baselineCount, onlineCount]);

  const resetBaseline = (): void => {
    setBaselineCount(onlineCount);
  };

  return { hasChanged, resetBaseline };
};
