import { PartialPositionRecordDefinition } from './definitions/partial-position-record-definition';
import { EquipmentImagePaths, Position } from '../../enums/equipment-positions';
import { InventoryItemTypes } from '../../enums/inventory-item-types';

export const cosmicItemRecord: Partial<
  Record<InventoryItemTypes, string | PartialPositionRecordDefinition>
> = {
  [InventoryItemTypes.BODY]: `${EquipmentImagePaths.COSMIC_ITEMS}/body-armour-cosmic.gif`,
  [InventoryItemTypes.FEET]: `${EquipmentImagePaths.COSMIC_ITEMS}/boots-cosmic.gif`,
  [InventoryItemTypes.LEGGINGS]: `${EquipmentImagePaths.COSMIC_ITEMS}/leggings-cosmic.gif`,
  [InventoryItemTypes.HELMET]: `${EquipmentImagePaths.COSMIC_ITEMS}/helmet-cosmic.gif`,
  [InventoryItemTypes.GLOVES]: {
    [Position.GLOVES_RIGHT]: `${EquipmentImagePaths.COSMIC_ITEMS}/cosmic-glove-right.gif`,
    [Position.GLOVES_LEFT]: `${EquipmentImagePaths.COSMIC_ITEMS}/cosmic-glove-left.gif`,
  },
  [InventoryItemTypes.SLEEVES]: {
    [Position.SLEEVES_RIGHT]: `${EquipmentImagePaths.COSMIC_ITEMS}/right-sleevel-cosmic.gif`,
    [Position.SLEEVES_LEFT]: `${EquipmentImagePaths.COSMIC_ITEMS}/left-sleeve-cosmic.gif`,
  },
  [InventoryItemTypes.DAGGER]: `${EquipmentImagePaths.COSMIC_ITEMS}/dagger-cosmic.gif`,
  [InventoryItemTypes.SWORD]: `${EquipmentImagePaths.COSMIC_ITEMS}/sword-cosmic.gif`,
  [InventoryItemTypes.WAND]: `${EquipmentImagePaths.COSMIC_ITEMS}/wand-cosmic.gif`,
  [InventoryItemTypes.SPELL_HEALING]: `${EquipmentImagePaths.COSMIC_ITEMS}/spell-healing-cosmic.gif`,
  [InventoryItemTypes.SPELL_DAMAGE]: `${EquipmentImagePaths.COSMIC_ITEMS}/spell-damage-cosmic.gif`,
  [InventoryItemTypes.RING]: `${EquipmentImagePaths.COSMIC_ITEMS}/ring-cosmic.gif`,
  [InventoryItemTypes.FAN]: `${EquipmentImagePaths.COSMIC_ITEMS}/fan-cosmic.gif`,
  [InventoryItemTypes.CLAW]: `${EquipmentImagePaths.COSMIC_ITEMS}/claw-cosmic.gif`,
};
