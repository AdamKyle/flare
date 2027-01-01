import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import ActiveGemScrollCard from './active-gem-scroll-card';
import AllActiveGemScrollsListProps from './types/all-active-gem-scrolls-list-props';
import { useAllActiveGemScrolls } from '../api/hooks/use-all-active-gem-scrolls';
import { useGemScrollActions } from '../api/hooks/use-gem-scroll-actions';

import EmptyState from 'ui/empty-state/empty-state';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const AllActiveGemScrollsList = ({
  character_id: characterId,
}: AllActiveGemScrollsListProps): ReactNode => {
  const {
    data,
    loading,
    error,
    isLoadingMore,
    canLoadMore,
    onEndReached,
    setRefresh,
  } = useAllActiveGemScrolls(characterId);

  const {
    actingScrollId,
    successMessage,
    mutationError,
    fillMapScroll,
    fillLocationScroll,
    removeMapScroll,
    removeLocationScroll,
  } = useGemScrollActions({
    characterId,
    onSuccess: () => setRefresh((previous) => !previous),
  });

  const handleScroll = (event: React.UIEvent<HTMLDivElement>): void => {
    const target = event.currentTarget;
    const nearBottom =
      target.scrollHeight - target.scrollTop - target.clientHeight < 100;

    if (nearBottom) {
      onEndReached();
    }
  };

  const renderAlerts = (): ReactNode => {
    if (!mutationError && !successMessage) {
      return null;
    }

    const alertMessage = mutationError ?? successMessage ?? '';

    return <ApiErrorAlert apiError={alertMessage} />;
  };

  if (loading && data.length === 0) {
    return <InfiniteLoader />;
  }

  if (error) {
    return <ApiErrorAlert apiError={error.message ?? ''} />;
  }

  if (data.length === 0) {
    return (
      <div className="flex h-full min-h-0 flex-col px-4 py-4 sm:px-5">
        <EmptyState
          icon_class="ra ra-scroll-unfurled"
          title="No active Gem Scrolls"
          text="Use a Gem Scroll from your usable items to have it show here."
        />
      </div>
    );
  }

  return (
    <div className="flex h-full min-h-0 flex-col gap-2 px-4 py-4 sm:px-5">
      {renderAlerts()}
      <InfiniteScroll
        handle_scroll={handleScroll}
        height_class="h-full max-h-full"
      >
        <div className="flex flex-col gap-2">
          {data.map((scroll) => (
            <ActiveGemScrollCard
              key={`${scroll.is_map_scroll ? 'map' : 'location'}-${scroll.id}`}
              scroll={scroll}
              character_id={characterId}
              acting={actingScrollId === scroll.id}
              on_remove={() =>
                void (scroll.is_map_scroll
                  ? removeMapScroll(scroll.id)
                  : removeLocationScroll(scroll.id))
              }
              on_fill={(alchemyBagSlotId) =>
                void (scroll.is_map_scroll
                  ? fillMapScroll(scroll.id, alchemyBagSlotId)
                  : fillLocationScroll(scroll.id, alchemyBagSlotId))
              }
            />
          ))}
          {isLoadingMore && <InfiniteLoader />}
          {!canLoadMore && data.length > 0 && (
            <p className="text-center text-xs text-gray-700 dark:text-gray-400">
              No more active Gem Scrolls.
            </p>
          )}
        </div>
      </InfiniteScroll>
    </div>
  );
};

export default AllActiveGemScrollsList;
