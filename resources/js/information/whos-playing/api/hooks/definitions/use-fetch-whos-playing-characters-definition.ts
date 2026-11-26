import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import WhosPlayingCharacterDefinition from '../../definitions/whos-playing-character-definition';

export default interface UseFetchWhosPlayingCharactersDefinition {
  characters: WhosPlayingCharacterDefinition[];
  loading: boolean;
  error: AxiosErrorDefinition | null;
  isLoadingMore: boolean;
  onEndReached: () => void;
}
