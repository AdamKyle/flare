import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import { SetItemAction } from '../../../enums/set-item-action';

export default interface UseSetItemsActionApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  runSetItemsAction: (
    action: SetItemAction,
    setId: number,
    slotIds: number[]
  ) => Promise<void>;
}
