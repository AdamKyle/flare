import { UsableItemUseSource } from '../../enums/usable-item-use-source';

export default interface UseUsableItemUseActionsDefinition {
  isMutating: boolean;
  usingSlotId: number | null;
  error: string | null;
  successMessage: string | null;
  submitUseOne: (slotId: number, source: UsableItemUseSource) => void;
  submitUseAll: (slotId: number, source: UsableItemUseSource) => void;
  submitUseQuantity: (
    slotId: number,
    quantity: number,
    source: UsableItemUseSource
  ) => void;
}
