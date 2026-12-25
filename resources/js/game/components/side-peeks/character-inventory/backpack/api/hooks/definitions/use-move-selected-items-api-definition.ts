import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import MoveSelectedItemsRequestDefinition from '../../definitions/move-selected-items-request-definition';

export default interface UseMoveSelectedItemsApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  moveSelectedItems: (
    request: MoveSelectedItemsRequestDefinition
  ) => Promise<void>;
}
