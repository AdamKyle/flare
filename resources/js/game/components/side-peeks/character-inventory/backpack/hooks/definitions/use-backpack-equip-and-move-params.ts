import UseManageMultipleSelectedItemsApiParams from '../../../api/hooks/definitions/use-manage-multiple-selected-items-api-params';

export default interface UseBackpackEquipAndMoveParams {
  character_id: number;
  handle_selection: (params: UseManageMultipleSelectedItemsApiParams) => void;
  on_action_started: () => void;
  on_action_completed: () => void;
  set_success_message: (message: string) => void;
  refresh_backpack: () => void;
  on_equipment_changed?: () => void;
}
