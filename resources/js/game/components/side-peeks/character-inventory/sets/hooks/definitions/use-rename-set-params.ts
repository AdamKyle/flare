import { Dispatch, SetStateAction } from 'react';

import SetOptionDefinition from '../../definitions/set-options-definition';

export default interface UseRenameSetParams {
  character_id: number;
  selected_set: SetOptionDefinition | null;
  set_selected_set: Dispatch<SetStateAction<SetOptionDefinition | null>>;
  on_success: (successMessage: string) => void;
}
