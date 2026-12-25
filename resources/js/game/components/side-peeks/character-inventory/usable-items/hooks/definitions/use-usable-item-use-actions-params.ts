import { UsableItemUseSource } from '../../enums/usable-item-use-source';

export default interface UseUsableItemUseActionsParams {
  character_id: number;
  on_success: (source: UsableItemUseSource | null) => void;
}
