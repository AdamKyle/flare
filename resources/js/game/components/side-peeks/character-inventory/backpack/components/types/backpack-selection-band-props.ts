import { SelectedEquippableItemsOptions } from '../../enums/selected-equippable-items-options';

export default interface BackpackSelectionBandProps {
  selected_count: number;
  can_equip: boolean;
  on_clear: () => void;
  on_select_action: (action: SelectedEquippableItemsOptions) => void;
  focus_action: SelectedEquippableItemsOptions | null;
  on_focus_restored: () => void;
}
