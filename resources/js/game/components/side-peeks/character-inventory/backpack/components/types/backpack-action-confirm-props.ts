import { EquippableItemWithBase } from '../../../../../../api-definitions/items/equippable-item-definitions/base-equippable-item-definition';
import SetOptionDefinition from '../../../sets/definitions/set-options-definition';
import { SelectedEquippableItemsOptions } from '../../enums/selected-equippable-items-options';

export default interface BackpackActionConfirmProps {
  character_id: number;
  action_type: SelectedEquippableItemsOptions;
  selected_items: EquippableItemWithBase[];
  has_move_target_set: boolean;
  is_loading: boolean;
  on_move_set_change: (selectedSet: SetOptionDefinition | null) => void;
  on_cancel: () => void;
  on_confirm: () => void;
}
