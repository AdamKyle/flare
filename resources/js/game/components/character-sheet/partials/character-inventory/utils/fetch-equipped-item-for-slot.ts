import { match } from 'ts-pattern';

import { isTwoHandedType } from '../../../../../reusable-components/item/utils/item-comparison';
import BaseInventoryItemDefinition from '../../../../side-peeks/character-inventory/api-definitions/base-inventory-item-definition';
import { InventoryPositionDefinition } from '../enums/equipment-positions';
import { InventoryItemTypes } from '../enums/inventory-item-types';

export const fetchEquippedItemForSlot = (
  equippedItems: BaseInventoryItemDefinition[] | [],
  inventoryType: InventoryItemTypes | InventoryItemTypes[],
  position: InventoryPositionDefinition
): BaseInventoryItemDefinition | undefined => {
  if (!equippedItems) {
    return;
  }

  const allowedTypes = Array.isArray(inventoryType)
    ? inventoryType
    : [inventoryType];

  const itemInPosition = equippedItems.find(
    (equippedItem: BaseInventoryItemDefinition) =>
      allowedTypes.includes(equippedItem.type) &&
      equippedItem.position === position
  );

  if (itemInPosition) {
    return itemInPosition;
  }

  const oppositeHand = fetchOppositeHand(position);

  if (oppositeHand === null) {
    return;
  }

  return equippedItems.find(
    (equippedItem: BaseInventoryItemDefinition) =>
      isTwoHandedType(equippedItem.type) &&
      allowedTypes.includes(equippedItem.type) &&
      equippedItem.position === oppositeHand
  );
};

const fetchOppositeHand = (
  position: InventoryPositionDefinition
): InventoryPositionDefinition | null => {
  return match(position)
    .with(InventoryPositionDefinition.LEFT_HAND, () => {
      return InventoryPositionDefinition.RIGHT_HAND;
    })
    .with(InventoryPositionDefinition.RIGHT_HAND, () => {
      return InventoryPositionDefinition.LEFT_HAND;
    })
    .otherwise(() => null);
};
