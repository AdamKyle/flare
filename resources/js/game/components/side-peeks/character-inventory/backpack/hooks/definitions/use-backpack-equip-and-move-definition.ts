import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import SetOptionDefinition from '../../../sets/definitions/set-options-definition';
import { ItemSelectedType } from '../../../types/item-selected-type';

export default interface UseBackpackEquipAndMoveDefinition {
  is_moving: boolean;
  move_error: AxiosErrorDefinition | null;
  has_move_target_set: boolean;
  setMoveTargetSet: (set: SetOptionDefinition | null) => void;
  equipSelected: (selectedItems: ItemSelectedType) => void;
  moveSelected: (selectedItems: ItemSelectedType) => void;
}
