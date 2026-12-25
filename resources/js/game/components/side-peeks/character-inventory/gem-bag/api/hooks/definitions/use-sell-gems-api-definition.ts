import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

export default interface UseSellGemsApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  sellGems: (gemBagSlotId: number | null) => Promise<void>;
}
