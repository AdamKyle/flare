import PaginatedApiHandlerDefinition from 'api-handler/definitions/paginated-api-handler-definition';
import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';

import MapPlayerDefinition from '../definitions/map-player-definition';
import { MapApiUrls } from '../enums/map-api-urls';

export const useFetchMapPlayers = (
  characterId: number
): PaginatedApiHandlerDefinition<MapPlayerDefinition, never> =>
  UsePaginatedApiHandler<MapPlayerDefinition, never>(
    {
      url: MapApiUrls.MAP_PLAYERS,
      urlParams: { character: characterId },
      enabled: characterId > 0,
    },
    20
  );
