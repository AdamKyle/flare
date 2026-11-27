import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import WhosPlayingCharacterListProps from './types/whos-playing-character-list-props';
import WhosPlayingCharacterRow from './whos-playing-character-row';
import WhosPlayingCharacterDefinition from '../api/definitions/whos-playing-character-definition';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';
import { useFetchWhosPlayingCharacters } from '../api/hooks/use-fetch-whos-playing-characters';
import { WhosPlayingPresenceStatus } from '../enums/whos-playing-presence-status';
import { useCurrentTime } from '../hooks/use-current-time';
import { resolvePresenceStatus } from '../utils/resolve-presence-status';

import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const WhosPlayingCharacterList = ({
  period,
}: WhosPlayingCharacterListProps): ReactNode => {
  const {
    characters,
    loading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
  } = useFetchWhosPlayingCharacters(period);
  const now = useCurrentTime(period === WhosPlayingPeriod.NOW);

  const isOnlineNow = period === WhosPlayingPeriod.NOW;
  const emptyMessage = isOnlineNow
    ? 'Nobody is online right now.'
    : 'Nobody played during this period.';
  const listLabel = isOnlineNow ? 'Characters online' : 'Characters who played';
  const durationLabel = isOnlineNow ? 'Online for' : 'Played for';

  const handleScroll = (event: React.UIEvent<HTMLDivElement>): void => {
    const { scrollTop, scrollHeight, clientHeight } = event.currentTarget;

    if (scrollTop + clientHeight < scrollHeight - 10) {
      return;
    }

    onEndReached();
  };

  const resolveCharacterPresenceStatus = (
    character: WhosPlayingCharacterDefinition
  ): WhosPlayingPresenceStatus | null => {
    if (!isOnlineNow) {
      return null;
    }

    return resolvePresenceStatus(character.last_activity, now);
  };

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error && characters.length === 0) {
    return <ApiErrorAlert apiError="Unable to load the characters." />;
  }

  if (characters.length === 0) {
    return <p className="text-gray-700 dark:text-gray-300">{emptyMessage}</p>;
  }

  return (
    <>
      {error && <ApiErrorAlert apiError="Unable to load the characters." />}
      <InfiniteScroll
        height_class="h-auto max-h-96"
        aria_label={listLabel}
        handle_scroll={handleScroll}
      >
        <ul className="divide-y divide-gray-200 dark:divide-gray-700">
          {characters.map((character) => (
            <WhosPlayingCharacterRow
              key={character.name}
              character={character}
              duration_label={durationLabel}
              presence_status={resolveCharacterPresenceStatus(character)}
            />
          ))}
        </ul>
        {!canLoadMore && <p className="sr-only">End of the list.</p>}
        {isLoadingMore && <InfiniteLoader />}
      </InfiniteScroll>
    </>
  );
};

export default WhosPlayingCharacterList;
