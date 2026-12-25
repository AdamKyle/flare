import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

export default interface UseUnequipAllApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  unequipAll: (isSetEquipped: boolean) => Promise<void>;
}
