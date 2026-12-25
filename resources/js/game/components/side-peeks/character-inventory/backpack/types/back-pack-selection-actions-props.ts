import SetOptionDefinition from '../../sets/definitions/set-options-definition';
import { SelectedEquippableItemsOptions } from '../enums/selected-equippable-items-options';

export default interface BackPackSelectionActionsProps {
  character_id: number;
  on_action_bar_close: () => void;
  on_submit_action: () => void;
  on_move_set_change: (selectedSet: SetOptionDefinition | null) => void;
  action_type: SelectedEquippableItemsOptions;
  has_move_target_set: boolean;
  is_loading?: boolean;
}
