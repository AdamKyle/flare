import UseTargetedBackpackEquipDefinition from './definitions/use-targeted-backpack-equip-definition';
import UseTargetedBackpackEquipParams from './definitions/use-targeted-backpack-equip-params';
import { useCloseSidePeekEmitter } from '../../../base/hooks/use-close-side-peek-emitter';
import { useEquipmentManagementRestriction } from '../../hooks/use-equipment-management-restriction';
import { useEquipItem } from '../../inventory-item/api/hooks/use-equip-item';

export const useTargetedBackpackEquip = ({
  character_id: characterId,
  target_position: targetPosition,
  on_equipment_changed: onEquipmentChanged,
}: UseTargetedBackpackEquipParams): UseTargetedBackpackEquipDefinition => {
  const {
    is_restricted: isRestricted,
    restriction_message: restrictionMessage,
  } = useEquipmentManagementRestriction();
  const { closeSidePeek } = useCloseSidePeekEmitter();

  const handleEquipSuccess = (): void => {
    onEquipmentChanged?.();
    closeSidePeek();
  };

  const { loading, error, resetError, setRequestParams } = useEquipItem({
    character_id: characterId,
    on_success: handleEquipSuccess,
  });

  return {
    loading,
    error,
    restriction_message: restrictionMessage,
    is_restricted: isRestricted,
    resetFeedback: resetError,
    equipSelectedItem: (selectedItem) => {
      if (targetPosition === undefined) {
        return;
      }

      setRequestParams({
        slot_id: selectedItem.slot_id,
        equip_type: selectedItem.type,
        position: targetPosition,
      });
    },
  };
};
