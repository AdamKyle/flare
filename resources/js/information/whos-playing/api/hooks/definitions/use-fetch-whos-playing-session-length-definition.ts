import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import WhosPlayingSessionLengthDefinition from '../../definitions/whos-playing-session-length-definition';

export default interface UseFetchWhosPlayingSessionLengthDefinition {
  data: WhosPlayingSessionLengthDefinition | null;
  loading: boolean;
  error: AxiosErrorDefinition | null;
}
