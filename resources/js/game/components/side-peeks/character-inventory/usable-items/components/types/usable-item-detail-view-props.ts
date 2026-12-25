import BaseUsableItemDefinition from '../../../../../../api-definitions/items/usable-item-definitions/base-usable-item-definition';

export default interface UsableItemDetailViewProps {
  item: BaseUsableItemDefinition;
  character_id: number;
  use_error: string | null;
  use_success_message: string | null;
  cache_error: string | null;
  cache_success_message: string | null;
  using_cache_slot_id: number | null;
  is_quantity_mode: boolean;
  quantity: number;
  legal_use_count: number;
  is_mutating: boolean;
  on_close: () => void;
  on_use_cache: (slotId: number) => void;
  on_quantity_change: (value: string) => void;
  on_gem_scroll_activated: () => void;
  on_destroyed: (successMessage: string) => void;
}
