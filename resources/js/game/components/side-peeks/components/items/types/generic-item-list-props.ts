import React from 'react';

import { EquippableItemWithBase } from '../../../../../api-definitions/items/equippable-item-definitions/base-equippable-item-definition';
import BaseQuestItemDefinition from '../../../../../api-definitions/items/quest-item-definitions/base-quest-item-definition';
import { ItemSelectedType } from '../../../character-inventory/types/item-selected-type';
import { ItemSelectionStatus } from '../enums/item-selection-status';
import QuestItemOwnershipState from '../enums/quest-item-ownership-state';

export default interface GenericItemListProps {
  items: EquippableItemWithBase[] | BaseQuestItemDefinition[];
  on_click?: (item_id: number) => void;
  is_quest_items: boolean;
  on_scroll_to_end: (e: React.UIEvent<HTMLDivElement>) => void;
  on_selection_change?: (update: ItemSelectedType) => void;
  is_selection_disabled?: boolean;
  use_item_id?: boolean;
  quest_item_ownership_state?: QuestItemOwnershipState;
  is_selectable?: boolean;
  empty_message?: string;
  empty_state?: React.ReactNode;
  selected_ids?: number[];
  resolve_selection_status?: (
    item: EquippableItemWithBase | BaseQuestItemDefinition
  ) => ItemSelectionStatus | null;
}
