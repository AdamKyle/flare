import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

export default interface UseDestroyAlchemyItemsApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  destroyAlchemyItems: (slotId: number | null) => Promise<void>;
}
