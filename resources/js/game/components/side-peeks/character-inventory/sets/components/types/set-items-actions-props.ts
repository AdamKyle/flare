import SetOptionDefinition from '../../definitions/set-options-definition';

export default interface SetItemsActionsProps {
  character_id: number;
  selected_set: SetOptionDefinition;
  selected_slot_ids: number[];
  on_success: (successMessage: string) => void;
}
