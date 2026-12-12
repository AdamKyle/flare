import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';

import UseFetchWhosPlayingCharactersDefinition from './definitions/use-fetch-whos-playing-characters-definition';
import WhosPlayingCharacterDefinition from '../definitions/whos-playing-character-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';
import { WhosPlayingPeriod } from '../enums/whos-playing-period';

const CHARACTERS_PER_PAGE = 20;

export const useFetchWhosPlayingCharacters = (
  period: WhosPlayingPeriod
): UseFetchWhosPlayingCharactersDefinition => {
  const {
    data,
    loading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
    response,
  } = UsePaginatedApiHandler<WhosPlayingCharacterDefinition>(
    {
      url: WhosPlayingApiUrls.CHARACTERS,
      additionalParams: { period },
    },
    CHARACTERS_PER_PAGE
  );

  return {
    characters: data,
    total: response?.meta.pagination.total ?? 0,
    loading,
    error,
    canLoadMore,
    isLoadingMore,
    onEndReached,
  };
};
