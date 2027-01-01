import { InventoryPositionDefinition } from '../../../../../character-sheet/partials/character-inventory/enums/equipment-positions';

export default interface UseTargetedBackpackEquipParams {
  character_id: number;
  target_position?: InventoryPositionDefinition;
  on_equipment_changed?: () => void;
}
