import { useState } from 'react';

import UseBackpackEquipAndMoveDefinition from './definitions/use-backpack-equip-and-move-definition';
import UseBackpackEquipAndMoveParams from './definitions/use-backpack-equip-and-move-params';
import { CharacterInventoryApiUrls } from '../../api/enums/character-inventory-api-urls';
import SetOptionDefinition from '../../sets/definitions/set-options-definition';
import { ItemSelectedType } from '../../types/item-selected-type';
import { useMoveSelectedItemsApi } from '../api/hooks/use-move-selected-items-api';

export const useBackpackEquipAndMove = ({
  character_id,
  handle_selection,
  on_action_started,
  on_action_completed,
  set_success_message,
  refresh_backpack,
  on_equipment_changed,
}: UseBackpackEquipAndMoveParams): UseBackpackEquipAndMoveDefinition => {
  const [moveTargetSet, setMoveTargetSet] =
    useState<SetOptionDefinition | null>(null);

  const handleSelectionMoveOrEquipSuccess = (message: string): void => {
    on_action_completed();
    setMoveTargetSet(null);
    set_success_message(message);
    refresh_backpack();
    on_equipment_changed?.();
  };

  const handleEquipSelectedSuccess = (): void => {
    handleSelectionMoveOrEquipSuccess('Equipped the selected items.');
  };

  const handleEquipSelectedError = (): void => {
    refresh_backpack();
    on_equipment_changed?.();
  };

  const { loading, error, moveSelectedItems } = useMoveSelectedItemsApi({
    character_id,
    on_success: handleSelectionMoveOrEquipSuccess,
  });

  const equipSelected = (selectedItems: ItemSelectedType): void => {
    on_action_started();

    handle_selection({
      character_id,
      onSuccess: handleEquipSelectedSuccess,
      onError: handleEquipSelectedError,
      apiParams: selectedItems,
      url: CharacterInventoryApiUrls.CHARACTER_EQUIP_SELECTED,
    });
  };

  const moveSelected = (selectedItems: ItemSelectedType): void => {
    if (moveTargetSet === null) {
      return;
    }

    on_action_started();

    void moveSelectedItems({
      set_id: moveTargetSet.set_id,
      slot_ids: selectedItems.ids,
    });
  };

  return {
    is_moving: loading,
    move_error: error,
    has_move_target_set: moveTargetSet !== null,
    setMoveTargetSet,
    equipSelected,
    moveSelected,
  };
};
