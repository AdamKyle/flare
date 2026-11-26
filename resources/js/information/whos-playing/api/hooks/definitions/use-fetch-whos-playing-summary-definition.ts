import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import WhosPlayingSummaryDefinition from '../../definitions/whos-playing-summary-definition';

export default interface UseFetchWhosPlayingSummaryDefinition {
  data: WhosPlayingSummaryDefinition | null;
  loading: boolean;
  error: AxiosErrorDefinition | null;
}
