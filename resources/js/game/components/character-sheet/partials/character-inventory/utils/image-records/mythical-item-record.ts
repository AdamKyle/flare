import { PartialPositionRecordDefinition } from './definitions/partial-position-record-definition';
import { EquipmentImagePaths, Position } from '../../enums/equipment-positions';
import { InventoryItemTypes } from '../../enums/inventory-item-types';

export const mythicalItemRecord: Partial<
  Record<InventoryItemTypes, string | PartialPositionRecordDefinition>
> = {
  [InventoryItemTypes.BODY]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/body-armour-mythical.gif`,
  [InventoryItemTypes.FEET]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/mythical-boots.gif`,
  [InventoryItemTypes.LEGGINGS]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/leggings-mythical.gif`,
  [InventoryItemTypes.HELMET]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/helmet-mythical.gif`,
  [InventoryItemTypes.GLOVES]: {
    [Position.GLOVES_RIGHT]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/mythical-glove-right.gif`,
    [Position.GLOVES_LEFT]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/mythical-glove-left.gif`,
  },
  [InventoryItemTypes.SLEEVES]: {
    [Position.SLEEVES_RIGHT]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/right-sleevel-mythical.gif`,
    [Position.SLEEVES_LEFT]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/left-sleeve-mythical.gif`,
  },
  [InventoryItemTypes.DAGGER]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/dagger-mythical.gif`,
  [InventoryItemTypes.SWORD]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/sword-mythical.gif`,
  [InventoryItemTypes.WAND]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/wand-mythical.gif`,
  [InventoryItemTypes.SPELL_HEALING]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/spell-healing-mythical.gif`,
  [InventoryItemTypes.SPELL_DAMAGE]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/spell-damage-mythical.gif`,
  [InventoryItemTypes.RING]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/ring-mythical.gif`,
  [InventoryItemTypes.FAN]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/fan-mythical.gif`,
  [InventoryItemTypes.CLAW]: `${EquipmentImagePaths.MYTHICAL_ITEMS}/claw-mythical.gif`,
};
