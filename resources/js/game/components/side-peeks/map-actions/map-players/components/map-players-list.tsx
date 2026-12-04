import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useEffect, useState } from 'react';

import MapPlayersListItem from './map-players-list-item';
import MapPlayersListProps from './types/map-players-list-props';
import { useDebouncedValue } from '../../../../../../utils/hooks/use-debounced-value';
import { useInfiniteScroll } from '../../../../../../utils/hooks/use-infinite-scroll';
import MapPlayerDefinition from '../../../../map-section/api/definitions/map-player-definition';
import { useFetchMapPlayers } from '../../../../map-section/api/hooks/use-fetch-map-players';
import { removeDuplicateMapPlayers } from '../utils/remove-duplicate-map-players';

import { formatNumberWithCommas } from 'game-utils/format-number';

import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import Input from 'ui/input/input';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const UNABLE_TO_LOAD_PLAYERS_MESSAGE =
  'Unable to load the players on this map.';
const UNABLE_TO_LOAD_MORE_PLAYERS_MESSAGE =
  'Unable to load more players on this map.';
const NOBODY_ELSE_MESSAGE = 'Nobody else is on this map right now.';
const NO_MATCHING_PLAYERS_MESSAGE = 'No players match your search.';

const MapPlayersList = ({
  character_id: characterId,
}: MapPlayersListProps): ReactNode => {
  const {
    data,
    loading,
    error,
    isLoadingMore,
    response,
    searchText,
    onEndReached,
    setSearchText,
  } = useFetchMapPlayers(characterId);
  const { handleScroll } = useInfiniteScroll({ on_end_reached: onEndReached });
  const [searchInput, setSearchInput] = useState('');
  const debouncedSearchInput = useDebouncedValue(searchInput);

  const players = removeDuplicateMapPlayers(data);
  const playerCount = players.length;
  const hasNoPlayers = playerCount === 0;

  const hasSearchInput = searchInput.trim() !== '';
  const hasAppliedSearch = searchText !== '';
  const hasLoadedPlayers = response !== null && !loading;
  const showEmptyState = hasLoadedPlayers && hasNoPlayers;
  const isAloneOnMap = showEmptyState && !hasSearchInput && !hasAppliedSearch;
  const showSearch = !isAloneOnMap;
  const emptyStateMessage = hasAppliedSearch
    ? NO_MATCHING_PLAYERS_MESSAGE
    : NOBODY_ELSE_MESSAGE;

  const playerNoun = playerCount === 1 ? 'player' : 'players';
  const announcement = hasNoPlayers
    ? ''
    : `${formatNumberWithCommas(playerCount)} ${playerNoun} shown`;
  const statusAnnouncement = showEmptyState ? emptyStateMessage : announcement;

  useEffect(() => {
    setSearchText(debouncedSearchInput.trim());
  }, [debouncedSearchInput, setSearchText]);

  const renderPlayer = (player: MapPlayerDefinition): ReactNode => (
    <MapPlayersListItem key={player.name} player={player} />
  );

  const renderSearch = (): ReactNode => {
    if (!showSearch) {
      return null;
    }

    return (
      <Input
        on_change={setSearchInput}
        value={searchInput}
        clearable
        place_holder="Search players by name"
        aria_label="Search players by name"
      />
    );
  };

  const renderLoadMoreError = (): ReactNode => {
    if (!error) {
      return null;
    }

    return <ApiErrorAlert apiError={UNABLE_TO_LOAD_MORE_PLAYERS_MESSAGE} />;
  };

  const renderEmptyState = (): ReactNode => (
    <p className="text-gray-700 dark:text-gray-300">{emptyStateMessage}</p>
  );

  const renderBody = (): ReactNode => {
    if (error && hasNoPlayers) {
      return <ApiErrorAlert apiError={UNABLE_TO_LOAD_PLAYERS_MESSAGE} />;
    }

    if (showEmptyState) {
      return renderEmptyState();
    }

    if (hasNoPlayers) {
      return <InfiniteLoader />;
    }

    return (
      <>
        {renderLoadMoreError()}
        <InfiniteScroll
          handle_scroll={handleScroll}
          height_class="min-h-0 flex-1"
          aria_label="Players on this map"
        >
          <ul className="flex flex-col gap-2">{players.map(renderPlayer)}</ul>
          {isLoadingMore && <InfiniteLoader />}
        </InfiniteScroll>
      </>
    );
  };

  return (
    <div className="flex min-h-0 flex-1 flex-col gap-2">
      <p className="sr-only" aria-live="polite">
        {statusAnnouncement}
      </p>
      {renderSearch()}
      {renderBody()}
    </div>
  );
};

export default MapPlayersList;
