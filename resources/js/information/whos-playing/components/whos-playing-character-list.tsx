import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import WhosPlayingCharacterListProps from './types/whos-playing-character-list-props';
import WhosPlayingCharacterRowProps from './types/whos-playing-character-row-props';
import WhosPlayingCharacterRow from './whos-playing-character-row';
import WhosPlayingCharacterDefinition from '../api/definitions/whos-playing-character-definition';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';
import { useFetchWhosPlayingCharacters } from '../api/hooks/use-fetch-whos-playing-characters';
import { WhosPlayingPresenceStatus } from '../enums/whos-playing-presence-status';
import { useCurrentTime } from '../hooks/use-current-time';
import { formatActiveAgo } from '../utils/format-active-ago';
import { resolvePresenceStatus } from '../utils/resolve-presence-status';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const UNABLE_TO_LOAD_CHARACTERS_MESSAGE = 'Unable to load the characters.';
const PLAYED_PERIOD_NOTE =
  "Showing each character's total time played in the selected period.";
const END_OF_LIST_MESSAGE = "That's everyone.";
const SCROLL_HINT_MESSAGE = 'Scroll to load more';

const WhosPlayingCharacterList = ({
  period,
}: WhosPlayingCharacterListProps): ReactNode => {
  const isOnlineNow = period === WhosPlayingPeriod.NOW;

  const {
    characters,
    total,
    loading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
  } = useFetchWhosPlayingCharacters(period);
  const now = useCurrentTime();

  const emptyMessage = isOnlineNow
    ? 'Nobody is online right now.'
    : 'Nobody played during this period.';
  const listLabel = isOnlineNow ? 'Characters online' : 'Characters who played';
  const durationLabel = isOnlineNow ? 'Online for' : 'Played for';
  const hasCharacters = characters.length > 0;
  const shownCount = Math.min(characters.length, total);

  const resolveCharacterPresenceStatus = (
    character: WhosPlayingCharacterDefinition
  ): WhosPlayingPresenceStatus | null => {
    if (!isOnlineNow) {
      return null;
    }

    return resolvePresenceStatus(character.last_activity, now);
  };

  const characterRows = characters.map(
    (character): WhosPlayingCharacterRowProps => ({
      character,
      duration_label: durationLabel,
      presence_status: resolveCharacterPresenceStatus(character),
      active_ago: formatActiveAgo(character.last_activity, now),
    })
  );

  const handleScroll = (event: React.UIEvent<HTMLDivElement>): void => {
    const { scrollTop, scrollHeight, clientHeight } = event.currentTarget;

    if (scrollTop + clientHeight < scrollHeight - 10) {
      return;
    }

    onEndReached();
  };

  const renderCharacterRow = (
    rowProps: WhosPlayingCharacterRowProps
  ): ReactNode => (
    <WhosPlayingCharacterRow key={rowProps.character.name} {...rowProps} />
  );

  const renderPeriodNote = (): ReactNode => {
    if (isOnlineNow) {
      return null;
    }

    return (
      <Alert variant={AlertVariant.INFO} additional_css="lg:mt-0">
        {PLAYED_PERIOD_NOTE}
      </Alert>
    );
  };

  const renderLoadMoreError = (): ReactNode => {
    if (!error) {
      return null;
    }

    return (
      <ApiErrorAlert
        apiError={UNABLE_TO_LOAD_CHARACTERS_MESSAGE}
        additional_css="lg:mt-0"
      />
    );
  };

  const renderEndNote = (): ReactNode => {
    if (canLoadMore) {
      return null;
    }

    return (
      <p className="py-2.5 text-center text-sm text-gray-700 dark:text-gray-300">
        {END_OF_LIST_MESSAGE}
      </p>
    );
  };

  const renderScrollHint = (): ReactNode => {
    if (!canLoadMore) {
      return null;
    }

    return <span>{SCROLL_HINT_MESSAGE}</span>;
  };

  const renderListFooter = (): ReactNode => (
    <div className="mt-3.5 flex flex-wrap items-center justify-between gap-2.5 text-sm text-gray-700 dark:text-gray-300">
      <span aria-live="polite">
        Showing {formatNumberWithCommas(shownCount)} of{' '}
        {formatNumberWithCommas(total)}
      </span>
      {renderScrollHint()}
    </div>
  );

  const renderCharacterScroll = (): ReactNode => (
    <div className="lg:relative lg:min-h-64 lg:flex-1">
      <InfiniteScroll
        height_class="h-auto max-h-80 lg:max-h-none"
        additional_css="lg:absolute lg:inset-0"
        aria_label={listLabel}
        handle_scroll={handleScroll}
      >
        <ul className="divide-y divide-gray-200 dark:divide-gray-700">
          {characterRows.map(renderCharacterRow)}
        </ul>
        {renderEndNote()}
        {isLoadingMore && <InfiniteLoader />}
      </InfiniteScroll>
    </div>
  );

  const renderList = (): ReactNode => {
    if (loading) {
      return <InfiniteLoader />;
    }

    if (error && !hasCharacters) {
      return (
        <ApiErrorAlert
          apiError={UNABLE_TO_LOAD_CHARACTERS_MESSAGE}
          additional_css="lg:mt-0"
        />
      );
    }

    if (!hasCharacters) {
      return <p className="text-gray-700 dark:text-gray-300">{emptyMessage}</p>;
    }

    return (
      <>
        {renderLoadMoreError()}
        {renderCharacterScroll()}
        {renderListFooter()}
      </>
    );
  };

  return (
    <>
      {renderPeriodNote()}
      {renderList()}
    </>
  );
};

export default WhosPlayingCharacterList;
