import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import WhosPlayingCharacterRow from './whos-playing-character-row';
import { useFetchWhosPlayingCharacters } from '../api/hooks/use-fetch-whos-playing-characters';

import Card from 'ui/cards/card';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const WhosPlayingCharacters = (): ReactNode => {
  const {
    characters,
    loading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
  } = useFetchWhosPlayingCharacters();

  const handleScroll = (event: React.UIEvent<HTMLDivElement>): void => {
    const { scrollTop, scrollHeight, clientHeight } = event.currentTarget;

    if (scrollTop + clientHeight < scrollHeight - 10) {
      return;
    }

    onEndReached();
  };

  const renderCharacters = (): ReactNode => {
    if (characters.length === 0) {
      return (
        <p className="text-gray-700 dark:text-gray-300">
          Nobody is online right now.
        </p>
      );
    }

    return (
      <InfiniteScroll
        height_class="h-auto max-h-96"
        aria_label="Characters online"
        handle_scroll={handleScroll}
      >
        <ul className="divide-y divide-gray-200 dark:divide-gray-700">
          {characters.map((character) => (
            <WhosPlayingCharacterRow
              key={character.name}
              character={character}
            />
          ))}
        </ul>
        {!canLoadMore && <p className="sr-only">End of the list.</p>}
        {isLoadingMore && <InfiniteLoader />}
      </InfiniteScroll>
    );
  };

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error) {
    return <ApiErrorAlert apiError="Unable to load the characters online." />;
  }

  return (
    <Card>
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">
        Characters online
      </h2>

      {renderCharacters()}
    </Card>
  );
};

export default WhosPlayingCharacters;
