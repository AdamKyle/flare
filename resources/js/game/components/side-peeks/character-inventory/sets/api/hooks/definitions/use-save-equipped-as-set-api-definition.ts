import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

export default interface UseSaveEquippedAsSetApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  saveEquippedAsSet: (setId: number) => Promise<void>;
}
