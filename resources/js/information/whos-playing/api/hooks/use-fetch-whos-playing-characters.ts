import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';

import UseFetchWhosPlayingCharactersDefinition from './definitions/use-fetch-whos-playing-characters-definition';
import WhosPlayingCharacterDefinition from '../definitions/whos-playing-character-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';

const CHARACTERS_PER_PAGE = 20;

export const useFetchWhosPlayingCharacters =
  (): UseFetchWhosPlayingCharactersDefinition => {
    const { data, loading, error, canLoadMore, isLoadingMore, onEndReached } =
      UsePaginatedApiHandler<WhosPlayingCharacterDefinition>(
        { url: WhosPlayingApiUrls.CHARACTERS },
        CHARACTERS_PER_PAGE
      );

    return {
      characters: data,
      loading,
      error,
      canLoadMore,
      isLoadingMore,
      onEndReached,
    };
  };
