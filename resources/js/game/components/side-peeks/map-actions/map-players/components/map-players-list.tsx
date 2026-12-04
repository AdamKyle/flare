import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import MapPlayersListItem from './map-players-list-item';
import MapPlayersListProps from './types/map-players-list-props';
import { useInfiniteScroll } from '../../../../../../utils/hooks/use-infinite-scroll';
import MapPlayerDefinition from '../../../../map-section/api/definitions/map-player-definition';
import { useFetchMapPlayers } from '../../../../map-section/api/hooks/use-fetch-map-players';
import { removeDuplicateMapPlayers } from '../utils/remove-duplicate-map-players';

import { formatNumberWithCommas } from 'game-utils/format-number';

import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const UNABLE_TO_LOAD_PLAYERS_MESSAGE =
  'Unable to load the players on this map.';
const UNABLE_TO_LOAD_MORE_PLAYERS_MESSAGE =
  'Unable to load more players on this map.';

const MapPlayersList = ({
  character_id: characterId,
}: MapPlayersListProps): ReactNode => {
  const { data, loading, error, isLoadingMore, onEndReached } =
    useFetchMapPlayers(characterId);
  const { handleScroll } = useInfiniteScroll({ on_end_reached: onEndReached });

  const players = removeDuplicateMapPlayers(data);
  const playerCount = players.length;
  const hasNoPlayers = playerCount === 0;
  const playerNoun = playerCount === 1 ? 'player' : 'players';
  const announcement = `${formatNumberWithCommas(playerCount)} ${playerNoun} shown`;

  const renderPlayer = (player: MapPlayerDefinition): ReactNode => (
    <MapPlayersListItem key={player.name} player={player} />
  );

  const renderLoadMoreError = () => {
    if (!error) {
      return null;
    }

    return <ApiErrorAlert apiError={UNABLE_TO_LOAD_MORE_PLAYERS_MESSAGE} />;
  };

  if (loading && hasNoPlayers) {
    return <InfiniteLoader />;
  }

  if (error && hasNoPlayers) {
    return <ApiErrorAlert apiError={UNABLE_TO_LOAD_PLAYERS_MESSAGE} />;
  }

  return (
    <div className="flex min-h-0 flex-1 flex-col">
      <p className="sr-only" aria-live="polite">
        {announcement}
      </p>
      {renderLoadMoreError()}
      <InfiniteScroll
        handle_scroll={handleScroll}
        height_class="min-h-0 flex-1"
        aria_label="Players on this map"
      >
        <ul className="flex flex-col gap-2">{players.map(renderPlayer)}</ul>
        {isLoadingMore && <InfiniteLoader />}
      </InfiniteScroll>
    </div>
  );
};

export default MapPlayersList;
