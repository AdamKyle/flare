import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import WhosPlayingCharacterDefinition from '../../definitions/whos-playing-character-definition';

export default interface UseFetchWhosPlayingCharactersDefinition {
  characters: WhosPlayingCharacterDefinition[];
  total: number;
  loading: boolean;
  error: AxiosErrorDefinition | null;
  canLoadMore: boolean;
  isLoadingMore: boolean;
  onEndReached: () => void;
}
