import { isEmpty } from 'lodash';
import React, { ReactNode, useEffect, useRef, useState } from 'react';

import GenericItem from './generic-item';
import GenericItemListProps from './types/generic-item-list-props';
import { EquippableItemWithBase } from '../../../../api-definitions/items/equippable-item-definitions/base-equippable-item-definition';
import BaseQuestItemDefinition from '../../../../api-definitions/items/quest-item-definitions/base-quest-item-definition';
import { ItemSelectedType } from '../../character-inventory/types/item-selected-type';

import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';

const GenericItemList = ({
  items,
  is_quest_items,
  on_scroll_to_end,
  on_click,
  on_selection_change,
  is_selection_disabled,
  use_item_id,
  quest_item_ownership_state: questItemOwnershipState,
  is_selectable = true,
  empty_message,
  empty_state,
  selected_ids: controlledSelectedIds,
  resolve_selection_status: resolveSelectionStatus,
}: GenericItemListProps): ReactNode => {
  const [internalSelectedIds, setInternalSelectedIds] = useState<number[]>([]);

  const selectedIds = controlledSelectedIds ?? internalSelectedIds;

  const selectAllRef = useRef<HTMLInputElement | null>(null);

  const shownSlotIds = items.map((item) => item.slot_id);
  const hasAllSelected =
    shownSlotIds.length > 0 &&
    shownSlotIds.every((slotId) => selectedIds.includes(slotId));
  const hasAnySelected = shownSlotIds.some((slotId) =>
    selectedIds.includes(slotId)
  );
  const isSelectAllIndeterminate = hasAnySelected && !hasAllSelected;

  useEffect(() => {
    if (!selectAllRef.current) {
      return;
    }

    selectAllRef.current.indeterminate = isSelectAllIndeterminate;
  }, [isSelectAllIndeterminate]);

  const updateSelection = (nextIds: number[]): void => {
    const nextSelection: ItemSelectedType = { ids: nextIds };

    setInternalSelectedIds(nextIds);
    on_selection_change?.(nextSelection);
  };

  const handleClick = (
    item: EquippableItemWithBase | BaseQuestItemDefinition
  ) => {
    if (!on_click) {
      return;
    }

    if (use_item_id) {
      return on_click(item.item_id);
    }

    return on_click(item.slot_id);
  };

  const handleSelectAllChange = (
    event: React.ChangeEvent<HTMLInputElement>
  ) => {
    if (event.target.checked) {
      updateSelection(shownSlotIds);

      return;
    }

    updateSelection([]);
  };

  const handleSelectItem = (itemId: number, checked: boolean) => {
    if (checked) {
      updateSelection([...selectedIds, itemId]);

      return;
    }

    updateSelection(selectedIds.filter((selectedId) => selectedId !== itemId));
  };

  const isItemSelected = (id: number) => {
    return selectedIds.includes(id);
  };

  const renderSelectAllHeader = () => {
    if (is_quest_items || !is_selectable) {
      return null;
    }

    return (
      <div className="sticky top-0 z-10 rounded border-b border-gray-200 bg-white px-2 py-2 backdrop-blur-sm dark:border-gray-700 dark:bg-gray-800">
        <div className="flex items-center justify-between">
          <label
            htmlFor="select-all-visible"
            className="inline-flex items-center gap-2 text-gray-900 dark:text-gray-100"
          >
            <input
              id="select-all-visible"
              ref={selectAllRef}
              type="checkbox"
              className="accent-danube-600 dark:accent-danube-500 focus-visible:ring-danube-500 dark:focus-visible:ring-danube-400 h-5 w-5 rounded-md border-2 border-gray-700 focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-white focus-visible:outline-none dark:border-gray-300 dark:focus-visible:ring-offset-gray-900"
              checked={hasAllSelected}
              onChange={handleSelectAllChange}
              disabled={is_selection_disabled}
            />
            <span className="font-medium">Select all (visible)</span>
          </label>
        </div>
      </div>
    );
  };

  const renderBackPackItems = () => {
    if (isEmpty(items) && empty_state) {
      return empty_state;
    }

    if (isEmpty(items) && is_quest_items) {
      return (
        <div className="py-4 text-center">
          You have no quest items. Quest items are obtained by visiting
          locations and completing quests. Some items are used in subsequent
          quests while others have special effects that can unlock additional
          game content.
        </div>
      );
    }

    if (isEmpty(items) && empty_message) {
      return <div className="py-4 text-center">{empty_message}</div>;
    }

    if (isEmpty(items) && !is_quest_items) {
      return (
        <div className="py-4 text-center">
          You have nothing in your inventory that you can equip. Either use the
          shop, craft or fight monsters to get some items. You can also checkout
          the market board for items as well that other players might be
          selling!
        </div>
      );
    }

    return items.map(
      (item: EquippableItemWithBase | BaseQuestItemDefinition) => (
        <GenericItem
          key={item.slot_id}
          item={item}
          on_click={handleClick}
          is_selected={isItemSelected(item.slot_id)}
          on_item_selected={handleSelectItem}
          is_selection_disabled={is_selection_disabled}
          is_selectable={is_selectable}
          quest_item_ownership_state={questItemOwnershipState}
          selection_status={resolveSelectionStatus?.(item) ?? null}
        />
      )
    );
  };

  return (
    <div className="h-full w-full text-gray-800 dark:text-gray-200">
      <InfiniteScroll handle_scroll={on_scroll_to_end} additional_css={'my-2'}>
        {renderSelectAllHeader()}
        <h2 id="inventory-heading" className="sr-only">
          Inventory items
        </h2>
        <div role="group" aria-labelledby="inventory-heading">
          {renderBackPackItems()}
        </div>
      </InfiniteScroll>
    </div>
  );
};

export default GenericItemList;
