import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import { useEffect, useRef } from 'react';

import UseFetchWhosPlayingCharactersDefinition from './definitions/use-fetch-whos-playing-characters-definition';
import { useWhosPlayingRefreshKey } from '../../hooks/use-whos-playing-refresh-key';
import WhosPlayingCharacterDefinition from '../definitions/whos-playing-character-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';
import { WhosPlayingPeriod } from '../enums/whos-playing-period';

const CHARACTERS_PER_PAGE = 20;

export const useFetchWhosPlayingCharacters = (
  period: WhosPlayingPeriod
): UseFetchWhosPlayingCharactersDefinition => {
  const refreshKey = useWhosPlayingRefreshKey();

  const {
    data,
    loading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
    response,
    setPage,
    setRefresh,
  } = UsePaginatedApiHandler<WhosPlayingCharacterDefinition>(
    {
      url: WhosPlayingApiUrls.CHARACTERS,
      additionalParams: { period },
    },
    CHARACTERS_PER_PAGE
  );

  const handledRefreshKeyRef = useRef(refreshKey);

  useEffect(() => {
    if (handledRefreshKeyRef.current === refreshKey) {
      return;
    }

    handledRefreshKeyRef.current = refreshKey;
    setPage(1);
    setRefresh((previous) => !previous);
  }, [refreshKey, setPage, setRefresh]);

  const isInitialLoading = loading && data.length === 0;

  return {
    characters: data,
    total: response?.meta.pagination.total ?? 0,
    loading: isInitialLoading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
  };
};
