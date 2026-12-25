import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import RenameSetRequestDefinition from '../../definitions/rename-set-request-definition';

export default interface UseRenameSetApiDefinition {
  loading: boolean;
  error: AxiosErrorDefinition | null;
  renameSet: (request: RenameSetRequestDefinition) => Promise<void>;
}
