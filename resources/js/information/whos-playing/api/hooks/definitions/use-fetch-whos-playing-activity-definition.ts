import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import WhosPlayingActivityDefinition from '../../definitions/whos-playing-activity-definition';

export default interface UseFetchWhosPlayingActivityDefinition {
  data: WhosPlayingActivityDefinition | null;
  loading: boolean;
  error: AxiosErrorDefinition | null;
}
