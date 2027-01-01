import ApiErrorAlert from 'api-handler/components/api-error-alert';
import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import { AnimatePresence } from 'framer-motion';
import { debounce, isNil } from 'lodash';
import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { match } from 'ts-pattern';

import BackpackActionConfirm from './components/backpack-action-confirm';
import BackpackFilters from './components/backpack-filters';
import BackpackSelectionBand from './components/backpack-selection-band';
import { SelectedEquippableItemsOptions } from './enums/selected-equippable-items-options';
import { useBackpackEquipAndMove } from './hooks/use-backpack-equip-and-move';
import { useBackpackFilters } from './hooks/use-backpack-filters';
import { useTargetedBackpackEquip } from './hooks/use-targeted-backpack-equip';
import BackpackFilterDefinition from './types/backpack-filter-definition';
import { resolveBulkActionAllowed } from './utils/resolve-bulk-action-allowed';
import { useInfiniteScroll } from '../../../../../utils/hooks/use-infinite-scroll';
import { EquippableItemWithBase } from '../../../../api-definitions/items/equippable-item-definitions/base-equippable-item-definition';
import BaseQuestItemDefinition from '../../../../api-definitions/items/quest-item-definitions/base-quest-item-definition';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { ItemSelectionStatus } from '../../components/items/enums/item-selection-status';
import GenericItemList from '../../components/items/generic-item-list';
import { isQuestItem } from '../../components/items/utils/is-quest-item';
import { CharacterInventoryApiUrls } from '../api/enums/character-inventory-api-urls';
import { useManageMultipleSelectedItemsApi } from '../api/hooks/use-manage-multiple-selected-items-api';
import { useEquipmentManagementRestriction } from '../hooks/use-equipment-management-restriction';
import { useOpenGameCardFromInventory } from '../hooks/use-open-game-card-from-inventory';
import InventoryItemDetailStack from '../inventory-item/inventory-item-detail-stack';
import BackpackItemsProps from './types/backpack-items-props';
import { ItemSelectedType } from '../types/item-selected-type';

import InventoryCountDefinition from 'game-data/api-data-definitions/character/inventory-counts-definition';
import { GameDataError } from 'game-data/components/game-data-error';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import EmptyState from 'ui/empty-state/empty-state';
import Input from 'ui/input/input';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import Separator from 'ui/separator/separator';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const SELECTION_STATUS_BY_ACTION: Partial<
  Record<SelectedEquippableItemsOptions, ItemSelectionStatus>
> = {
  [SelectedEquippableItemsOptions.SELL]: ItemSelectionStatus.WILL_BE_SOLD,
  [SelectedEquippableItemsOptions.DESTROY]:
    ItemSelectionStatus.WILL_BE_DESTROYED,
  [SelectedEquippableItemsOptions.DISENCHANT]:
    ItemSelectionStatus.WILL_BE_DISENCHANTED,
};

const BackpackItems = ({
  character,
  on_switch_view,
  update_character,
  initial_search_text,
  initial_filters,
  target_position,
  on_equipment_changed,
}: BackpackItemsProps) => {
  const [slotId, setSlotId] = useState<number | null>(null);
  const [selection, setSelection] = useState<ItemSelectedType | null>(null);
  const [actionSelected, setActionSelected] =
    useState<SelectedEquippableItemsOptions | null>(null);
  const [cancelledAction, setCancelledAction] =
    useState<SelectedEquippableItemsOptions | null>(null);
  const [isSelectionDisabled, setIsSelectionDisabled] = useState(false);
  const [closeSuccessMessage, setCloseSuccessMessage] = useState(false);
  const [equippedItemSuccessMessage, setEquippedItemSuccessMessage] = useState<
    string | null
  >(null);
  const [searchInput, setSearchInput] = useState(initial_search_text ?? '');

  const { is_restricted } = useEquipmentManagementRestriction();
  const { openShopCard, openCraftingCard } = useOpenGameCardFromInventory();

  const {
    data,
    error,
    loading,
    searchText,
    setSearchText,
    onEndReached,
    setRefresh,
    setPage,
    setFilters,
  } = UsePaginatedApiHandler<EquippableItemWithBase, BackpackFilterDefinition>({
    url: CharacterInventoryApiUrls.CHARACTER_INVENTORY,
    urlParams: { character: character.id },
    initialSearchText: initial_search_text,
    initialFilters: initial_filters,
  });

  const handleFiltersChange = useCallback(
    (filters: BackpackFilterDefinition): void => {
      setSelection(null);
      setFilters(filters);
    },
    [setFilters]
  );

  const backpackFilters = useBackpackFilters({
    initial_filters,
    setFilters: handleFiltersChange,
  });

  const {
    successMessage,
    error: multipleSelectionError,
    handleSelection,
    loading: multipleSelectionLoading,
  } = useManageMultipleSelectedItemsApi();

  const debouncedSetSearchText = useMemo(
    () => debounce((value: string) => setSearchText(value), 300),
    [setSearchText]
  );

  useEffect(() => {
    return () => {
      debouncedSetSearchText.cancel();
    };
  }, [debouncedSetSearchText]);

  const handleSelectionChange = (update: ItemSelectedType) => {
    setSelection(update);
  };

  const refreshBackpack = (): void => {
    setPage(1);
    setRefresh((previous) => !previous);
  };

  const resetSelectionAction = (): void => {
    setActionSelected(null);
    setIsSelectionDisabled(false);
    setCloseSuccessMessage(false);
    setSelection(null);
  };

  const handleSelectionActionStarted = (): void => {
    setCloseSuccessMessage(true);
  };

  const handleMultiActionApiSuccess = (
    inventory_count: InventoryCountDefinition | undefined
  ) => {
    resetSelectionAction();

    if (update_character && inventory_count !== undefined) {
      update_character({ inventory_count: inventory_count });
    }

    refreshBackpack();
  };

  const backpackEquipAndMove = useBackpackEquipAndMove({
    character_id: character.id,
    handle_selection: handleSelection,
    on_action_started: handleSelectionActionStarted,
    on_action_completed: resetSelectionAction,
    set_success_message: setEquippedItemSuccessMessage,
    refresh_backpack: refreshBackpack,
    on_equipment_changed,
  });

  const handleActionSectionSubmission = () => {
    if (!selection) {
      return;
    }

    if (actionSelected === SelectedEquippableItemsOptions.EQUIP) {
      backpackEquipAndMove.equipSelected(selection);

      return;
    }

    if (actionSelected === SelectedEquippableItemsOptions.MOVE) {
      backpackEquipAndMove.moveSelected(selection);

      return;
    }

    const url = match(actionSelected)
      .with(
        SelectedEquippableItemsOptions.SELL,
        () => CharacterInventoryApiUrls.CHARACTER_SELL_SELECTED
      )
      .with(
        SelectedEquippableItemsOptions.DESTROY,
        () => CharacterInventoryApiUrls.CHARACTER_DESTROY_SELECTED
      )
      .with(
        SelectedEquippableItemsOptions.DISENCHANT,
        () => CharacterInventoryApiUrls.CHARACTER_DISENCHANT_SELECTED
      )
      .otherwise(() => null);

    if (!url) {
      return;
    }

    setCloseSuccessMessage(true);

    handleSelection({
      character_id: character.id,
      onSuccess: handleMultiActionApiSuccess,
      apiParams: selection,
      url: url,
    });
  };

  const targetedEquip = useTargetedBackpackEquip({
    character_id: character.id,
    target_position,
    on_equipment_changed,
  });

  const hasSearchText = searchText !== '';
  const isOpenedFromDoll = target_position !== undefined;
  const hasActiveFilters =
    backpackFilters.equipmentFilter !== null ||
    backpackFilters.equipmentSubtype !== null ||
    backpackFilters.rarityFilter !== null;
  const isBackpackEmpty =
    data.length === 0 && !hasSearchText && !hasActiveFilters;

  const clearItemFeedback = (): void => {
    targetedEquip.resetFeedback();
    setEquippedItemSuccessMessage(null);
  };

  const handleItemActionSuccess = (successMessage: string): void => {
    setEquippedItemSuccessMessage(successMessage);
    setSlotId(null);
    refreshBackpack();
    on_equipment_changed?.();
  };

  const handleOnItemClick = (slot_id: number) => {
    clearItemFeedback();
    setSlotId(slot_id);
  };

  const onActionBarClose = () => {
    setCancelledAction(actionSelected);
    setActionSelected(null);
    setIsSelectionDisabled(false);
    backpackEquipAndMove.setMoveTargetSet(null);
    setCloseSuccessMessage(true);
  };

  const handleSearch = (value: string) => {
    setSelection(null);
    setSearchInput(value);
    debouncedSetSearchText(value.trim());
    setCloseSuccessMessage(true);
  };

  const handleClearSearch = () => {
    debouncedSetSearchText.cancel();
    setSearchInput('');
    setSearchText('');
  };

  const handleCloseItemView = () => {
    clearItemFeedback();
    setSlotId(null);
    setCloseSuccessMessage(true);
  };

  const handleSelectAction = (action: SelectedEquippableItemsOptions) => {
    setActionSelected(action);
    setIsSelectionDisabled(true);
    setCloseSuccessMessage(true);
  };

  const handleClearSelection = () => {
    setSelection(null);
  };

  const handleFocusRestored = () => {
    setCancelledAction(null);
  };

  const selectedIds = selection?.ids ?? [];
  const hasSelection = selectedIds.length > 0;
  const selectedItems = data.filter((item) =>
    selectedIds.includes(item.slot_id)
  );

  const resolveSelectionStatus = (
    item: EquippableItemWithBase | BaseQuestItemDefinition
  ): ItemSelectionStatus | null => {
    if (
      actionSelected === null ||
      isQuestItem(item) ||
      !selectedIds.includes(item.slot_id)
    ) {
      return null;
    }

    const isAllowed = resolveBulkActionAllowed(item, actionSelected);

    if (isAllowed === null) {
      return null;
    }

    if (!isAllowed) {
      return ItemSelectionStatus.STAYS_IN_BACKPACK;
    }

    return SELECTION_STATUS_BY_ACTION[actionSelected] ?? null;
  };

  const { handleScroll: handleInventoryScroll } = useInfiniteScroll({
    on_end_reached: onEndReached,
  });

  if (error) {
    return (
      <div className={'p-4'}>
        <GameDataError />
      </div>
    );
  }

  if (loading) {
    return (
      <div className={'p-4'}>
        <InfiniteLoader />
      </div>
    );
  }

  const renderSuccessMessage = () => {
    const message = equippedItemSuccessMessage || successMessage;

    if (!message) {
      return null;
    }

    return (
      <div className="my-2">
        <Alert
          variant={AlertVariant.SUCCESS}
          closable
          force_close={closeSuccessMessage}
        >
          {message}
        </Alert>
      </div>
    );
  };

  const renderSelectionError = () => {
    const selectionError =
      multipleSelectionError ?? backpackEquipAndMove.move_error;

    if (!selectionError) {
      return null;
    }

    return <ApiErrorAlert apiError={selectionError.message} />;
  };

  const renderSelectionActions = () => {
    if (!hasSelection) {
      return null;
    }

    return <div className="px-4 pt-2">{renderSelectionError()}</div>;
  };

  const renderSelectionBand = () => {
    if (!hasSelection) {
      return null;
    }

    if (actionSelected !== null) {
      return (
        <BackpackActionConfirm
          character_id={character.id}
          action_type={actionSelected}
          selected_items={selectedItems}
          has_move_target_set={backpackEquipAndMove.has_move_target_set}
          is_loading={
            multipleSelectionLoading || backpackEquipAndMove.is_moving
          }
          on_move_set_change={backpackEquipAndMove.setMoveTargetSet}
          on_cancel={onActionBarClose}
          on_confirm={handleActionSectionSubmission}
        />
      );
    }

    return (
      <BackpackSelectionBand
        selected_count={selectedIds.length}
        can_equip={!is_restricted}
        on_clear={handleClearSelection}
        on_select_action={handleSelectAction}
        focus_action={cancelledAction}
        on_focus_restored={handleFocusRestored}
      />
    );
  };

  const renderTargetedEquipRestriction = () => {
    if (targetedEquip.restriction_message === null) {
      return null;
    }

    return (
      <Alert variant={AlertVariant.WARNING}>
        {targetedEquip.restriction_message}
      </Alert>
    );
  };

  const renderTargetedEquipError = () => {
    if (targetedEquip.error === null) {
      return null;
    }

    return <ApiErrorAlert apiError={targetedEquip.error.message} />;
  };

  const renderTargetedEquipNotice = () => {
    return (
      <>
        {renderTargetedEquipRestriction()}
        {renderTargetedEquipError()}
      </>
    );
  };

  const renderSearchAndFilters = () => {
    if (isBackpackEmpty) {
      return null;
    }

    return (
      <>
        <div className="px-4 pt-2">
          <Input
            on_change={handleSearch}
            place_holder={'Search items'}
            aria_label="Search items"
            clearable
            value={searchInput}
          />
        </div>
        <BackpackFilters {...backpackFilters} />
      </>
    );
  };

  const renderEmptyState = () => {
    if (hasSearchText) {
      return (
        <EmptyState
          icon_class="fas fa-search"
          title={`No items match "${searchText}"`}
          text="Check the spelling, or clear the search to see everything in your backpack."
          actions={[
            {
              label: 'Clear search',
              variant: ButtonVariant.PRIMARY,
              on_click: handleClearSearch,
            },
          ]}
        />
      );
    }

    if (hasActiveFilters) {
      return (
        <EmptyState
          icon_class="fas fa-filter"
          title="No items match your filters"
          text="Change or clear the filters to see more of your backpack."
        />
      );
    }

    return (
      <EmptyState
        icon_class="ra ra-player"
        title="Your backpack is empty"
        text="Gear you get from fighting monsters, the shop, crafting or the market board goes here."
        actions={[
          {
            label: 'Open Shop',
            variant: ButtonVariant.PRIMARY,
            on_click: openShopCard,
          },
          {
            label: 'Open Craft',
            variant: ButtonVariant.PRIMARY,
            on_click: openCraftingCard,
          },
        ]}
      />
    );
  };

  const renderQuestItemsButton = () => {
    if (isOpenedFromDoll) {
      return null;
    }

    return (
      <>
        <div className="flex justify-center p-4">
          <Button
            on_click={() => on_switch_view(false)}
            label="Quest Items"
            variant={ButtonVariant.PRIMARY}
          />
        </div>
        <Separator />
      </>
    );
  };

  const renderInventoryOverlay = () => {
    if (isNil(slotId)) {
      return null;
    }

    const selectedItem = data.find((item) => item.slot_id === slotId) ?? null;
    const footerOptions: SidePeekOptionDefinition[] | undefined =
      target_position !== undefined && selectedItem !== null
        ? [
            {
              id: 'equip-target-position',
              label: 'Equip',
              loading_label: 'Equipping...',
              variant: ButtonVariant.SUCCESS,
              loading: targetedEquip.loading,
              disabled: targetedEquip.is_restricted,
              aria_label: `Equip ${selectedItem.name}`,
              on_click: () => {
                targetedEquip.equipSelectedItem(selectedItem);
              },
            },
          ]
        : undefined;
    const notice =
      target_position === undefined ? undefined : renderTargetedEquipNotice();

    return (
      <InventoryItemDetailStack
        slot_id={slotId}
        character_id={character.id}
        aria_label="Item Details"
        on_close={handleCloseItemView}
        on_action={handleItemActionSuccess}
        show_actions={target_position === undefined}
        footer_options={footerOptions}
        notice={notice}
      />
    );
  };

  return (
    <div
      className="relative flex h-full flex-col overflow-hidden"
      data-guide-target={GuideTargets.INVENTORY_BACKPACK_CONTENT}
    >
      {renderQuestItemsButton()}
      {renderSuccessMessage()}
      {renderSearchAndFilters()}
      {renderSelectionActions()}
      <div className="min-h-0 flex-1">
        <GenericItemList
          items={data}
          is_quest_items={false}
          on_scroll_to_end={handleInventoryScroll}
          on_click={handleOnItemClick}
          on_selection_change={handleSelectionChange}
          is_selection_disabled={isSelectionDisabled}
          selected_ids={selectedIds}
          resolve_selection_status={resolveSelectionStatus}
          empty_state={renderEmptyState()}
        />
      </div>
      {renderSelectionBand()}
      <AnimatePresence mode="wait">{renderInventoryOverlay()}</AnimatePresence>
    </div>
  );
};

export default BackpackItems;
