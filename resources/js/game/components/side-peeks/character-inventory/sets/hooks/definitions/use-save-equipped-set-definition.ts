import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

export default interface UseSaveEquippedSetDefinition {
  can_save_equipped_gear: boolean;
  is_saving: boolean;
  error: AxiosErrorDefinition | null;
  saveEquippedAsSet: (setId: number) => Promise<void>;
}
