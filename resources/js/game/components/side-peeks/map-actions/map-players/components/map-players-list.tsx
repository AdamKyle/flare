import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import MapPlayersListItem from './map-players-list-item';
import MapPlayersListProps from './types/map-players-list-props';
import { useInfiniteScroll } from '../../../../../../utils/hooks/use-infinite-scroll';
import MapPlayerDefinition from '../../../../map-section/api/definitions/map-player-definition';
import { useFetchMapPlayers } from '../../../../map-section/api/hooks/use-fetch-map-players';

import { formatNumberWithCommas } from 'game-utils/format-number';

import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const MapPlayersList = ({
  character_id: characterId,
}: MapPlayersListProps): ReactNode => {
  const { data, loading, error, isLoadingMore, onEndReached } =
    useFetchMapPlayers(characterId);
  const { handleScroll } = useInfiniteScroll({ on_end_reached: onEndReached });

  const playerCount = data.length;
  const playerNoun = playerCount === 1 ? 'player' : 'players';
  const announcement = `${formatNumberWithCommas(playerCount)} ${playerNoun} shown`;

  const renderPlayer = (player: MapPlayerDefinition): ReactNode => (
    <MapPlayersListItem key={player.name} player={player} />
  );

  if (loading && data.length === 0) {
    return <InfiniteLoader />;
  }

  if (error) {
    return <ApiErrorAlert apiError={error.message ?? ''} />;
  }

  return (
    <div className="min-h-0 flex-1">
      <p className="sr-only" aria-live="polite">
        {announcement}
      </p>
      <InfiniteScroll
        handle_scroll={handleScroll}
        height_class="h-full max-h-full"
        aria_label="Players on this map"
      >
        <ul className="flex flex-col gap-2">{data.map(renderPlayer)}</ul>
        {isLoadingMore && <InfiniteLoader />}
      </InfiniteScroll>
    </div>
  );
};

export default MapPlayersList;
