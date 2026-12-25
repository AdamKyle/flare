import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import UnequipItemRequestDefinition from '../../definitions/unequip-item-request-definition';

export default interface UseUnequipItemApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  unequipItem: (request: UnequipItemRequestDefinition) => Promise<void>;
}
