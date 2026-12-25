import BaseUsableItemDefinition from '../../../../../api-definitions/items/usable-item-definitions/base-usable-item-definition';

export default interface UsableItemDetailOptionsParams {
  item: BaseUsableItemDefinition | null;
  legal_use_count: number;
  is_quantity_mode: boolean;
  quantity: number;
  is_mutating: boolean;
  on_use_one: (slotId: number) => void;
  on_use_all: (slotId: number) => void;
  on_use_quantity: (slotId: number, quantity: number) => void;
  on_start_quantity_mode: () => void;
  on_cancel_quantity_mode: () => void;
}
