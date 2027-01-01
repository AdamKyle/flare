import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import { AnimatePresence } from 'framer-motion';
import { debounce } from 'lodash';
import React, { useCallback, useEffect, useMemo, useState } from 'react';

import { useUseCurrencyCacheApi } from './api/hooks/use-use-currency-cache-api';
import DestroyAlchemyActions from './components/destroy-alchemy-actions';
import UsableItemActionFeedback from './components/usable-item-action-feedback';
import UsableItemDetailView from './components/usable-item-detail-view';
import UsableItemsFilters from './components/usable-items-filters';
import { UsableItemUseSource } from './enums/usable-item-use-source';
import { useUsableItemDetailQuantity } from './hooks/use-usable-item-detail-quantity';
import { useUsableItemFilters } from './hooks/use-usable-item-filters';
import { useUsableItemUseActions } from './hooks/use-usable-item-use-actions';
import UsableItemsProps from './types/usable-items-props';
import { buildUsableItemDetailOptions } from './utils/build-usable-item-detail-options';
import { resolveAlchemyLegalUseCount } from './utils/resolve-alchemy-legal-use-count';
import { useInfiniteScroll } from '../../../../../utils/hooks/use-infinite-scroll';
import BaseUsableItemDefinition from '../../../../api-definitions/items/usable-item-definitions/base-usable-item-definition';
import UsableItemsList from '../../components/items/usable-items-list';
import { CharacterInventoryApiUrls } from '../api/enums/character-inventory-api-urls';
import { useOpenGameCardFromInventory } from '../hooks/use-open-game-card-from-inventory';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import EmptyState from 'ui/empty-state/empty-state';
import Input from 'ui/input/input';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import { useSidePeekOptions } from 'ui/side-peek/options/hooks/use-side-peek-options';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const UsableItems = ({
  character_id,
  initial_item,
  initial_search_text,
  initial_filter,
}: UsableItemsProps) => {
  const { gameData } = useGameData();
  const activeBoons = gameData?.character?.active_boons ?? [];

  const [itemToView, setItemToView] = useState<BaseUsableItemDefinition | null>(
    initial_item ?? null
  );
  const [destroyMessage, setDestroyMessage] = useState<string | null>(null);
  const [searchInput, setSearchInput] = useState(initial_search_text ?? '');
  const { openCraftingCard } = useOpenGameCardFromInventory();

  const {
    data,
    error,
    loading,
    searchText,
    setSearchText,
    setFilters,
    onEndReached,
    setRefresh,
  } = UsePaginatedApiHandler<BaseUsableItemDefinition>({
    url: CharacterInventoryApiUrls.CHARACTER_USABLE_ITEMS,
    urlParams: { character: character_id },
    initialSearchText: initial_search_text,
  });

  const usableItemFilters = useUsableItemFilters({
    initial_filter,
    setFilters,
  });

  const hasNoUsableItems =
    data.length === 0 &&
    searchText === '' &&
    usableItemFilters.activeFilter === null;

  const detailLegalUseCount = itemToView
    ? resolveAlchemyLegalUseCount(itemToView, activeBoons, new Date())
    : 0;

  const {
    isQuantityMode: detailQuantityMode,
    quantity: detailQuantity,
    startQuantityMode,
    resetQuantity,
    changeQuantity: handleDetailQuantityChange,
  } = useUsableItemDetailQuantity({
    slot_id: itemToView?.slot_id ?? null,
    legal_use_count: detailLegalUseCount,
  });

  const handleUseSuccess = useCallback(
    (source: UsableItemUseSource | null): void => {
      setRefresh((previousValue) => !previousValue);

      if (source === UsableItemUseSource.DETAIL) {
        setItemToView(null);
      }

      resetQuantity();
    },
    [setRefresh, resetQuantity]
  );

  const handleCurrencyCacheUsed = (): void => {
    setRefresh((previousValue) => !previousValue);
    setItemToView(null);
  };

  const {
    isMutating,
    usingSlotId,
    error: useError,
    successMessage: useSuccessMessage,
    submitUseOne,
    submitUseAll,
    submitUseQuantity,
  } = useUsableItemUseActions({
    character_id,
    on_success: handleUseSuccess,
  });

  const {
    usingSlotId: usingCacheSlotId,
    error: cacheError,
    successMessage: cacheSuccessMessage,
    useCurrencyCache: submitCurrencyCacheUse,
  } = useUseCurrencyCacheApi({
    characterId: character_id,
    onSuccess: handleCurrencyCacheUsed,
  });

  const debouncedSetSearchText = useMemo(
    () => debounce((value: string) => setSearchText(value), 300),
    [setSearchText]
  );

  const { handleScroll: handleInventoryScroll } = useInfiniteScroll({
    on_end_reached: onEndReached,
  });

  const handleGemScrollActivated = (source: UsableItemUseSource): void => {
    setRefresh((previousValue) => !previousValue);

    if (source === UsableItemUseSource.DETAIL) {
      setItemToView(null);
    }

    resetQuantity();
  };

  const handleSearch = (value: string) => {
    setSearchInput(value);
    debouncedSetSearchText(value.trim());
  };

  const handleClearSearch = () => {
    debouncedSetSearchText.cancel();
    setSearchInput('');
    setSearchText('');
  };

  const handleViewItem = (itemId: number) => {
    const foundItem = data.find((item) => item.item_id === itemId);

    if (!foundItem) {
      return;
    }

    setItemToView(foundItem);
  };

  const handleCloseViewItem = () => {
    setItemToView(null);
    resetQuantity();
  };

  const handleAlchemyItemsDestroyed = (successMessage: string): void => {
    setDestroyMessage(successMessage);
    setItemToView(null);
    setRefresh((previousValue) => !previousValue);
  };

  const handleCloseDestroyMessage = (): void => {
    setDestroyMessage(null);
  };

  const handleUseCurrencyCache = (slotId: number): void => {
    void submitCurrencyCacheUse(slotId);
  };

  const handleDetailGemScrollActivated = (): void => {
    handleGemScrollActivated(UsableItemUseSource.DETAIL);
  };

  const detailOptions: SidePeekOptionDefinition[] = useMemo(
    () =>
      buildUsableItemDetailOptions({
        item: itemToView,
        legal_use_count: detailLegalUseCount,
        is_quantity_mode: detailQuantityMode,
        quantity: detailQuantity,
        is_mutating: isMutating,
        on_use_one: (slotId) =>
          submitUseOne(slotId, UsableItemUseSource.DETAIL),
        on_use_all: (slotId) =>
          submitUseAll(slotId, UsableItemUseSource.DETAIL),
        on_use_quantity: (slotId, quantity) =>
          submitUseQuantity(slotId, quantity, UsableItemUseSource.DETAIL),
        on_start_quantity_mode: startQuantityMode,
        on_cancel_quantity_mode: resetQuantity,
      }),
    [
      itemToView,
      detailLegalUseCount,
      detailQuantityMode,
      detailQuantity,
      isMutating,
      submitUseOne,
      submitUseAll,
      submitUseQuantity,
      startQuantityMode,
      resetQuantity,
    ]
  );

  useSidePeekOptions(detailOptions);

  useEffect(() => {
    if (!initial_filter) {
      return;
    }

    setFilters({ [initial_filter]: true });
  }, [initial_filter, setFilters]);

  useEffect(() => {
    if (!initial_item) {
      return;
    }

    setItemToView(initial_item);
  }, [initial_item]);

  useEffect(() => {
    return () => {
      debouncedSetSearchText.cancel();
    };
  }, [debouncedSetSearchText]);

  if (error) {
    return (
      <div className={'p-4'}>
        <GameDataError />
      </div>
    );
  }

  if (loading && data.length === 0) {
    return (
      <div className={'p-4'}>
        <InfiniteLoader />
      </div>
    );
  }

  const renderDestroyMessage = () => {
    if (destroyMessage === null) {
      return null;
    }

    return (
      <Alert
        variant={AlertVariant.SUCCESS}
        closable
        on_close={handleCloseDestroyMessage}
      >
        {destroyMessage}
      </Alert>
    );
  };

  const renderDestroyAll = () => {
    if (data.length === 0) {
      return null;
    }

    return (
      <DestroyAlchemyActions
        character_id={character_id}
        slot_id={null}
        item_name={null}
        on_destroyed={handleAlchemyItemsDestroyed}
      />
    );
  };

  const renderSearchAndFilters = () => {
    if (hasNoUsableItems) {
      return null;
    }

    return (
      <>
        <div className="px-4 pt-4">
          <Input
            on_change={handleSearch}
            place_holder={'Search items'}
            aria_label="Search usable items"
            value={searchInput}
            clearable
          />
        </div>
        <UsableItemsFilters {...usableItemFilters} />
      </>
    );
  };

  const renderEmptyState = () => {
    if (searchText !== '') {
      return (
        <EmptyState
          icon_class="fas fa-search"
          title={`No items match "${searchText}"`}
          text="Check the spelling, or clear the search to see all your usable items."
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

    if (usableItemFilters.activeFilter !== null) {
      return (
        <EmptyState
          icon_class="fas fa-filter"
          title="No items match your filter"
          text="Change or clear the filter to see all your usable items."
        />
      );
    }

    return (
      <EmptyState
        icon_class="ra ra-bottle-vapors"
        title="No usable items"
        text="Craft potions, kingdom attack items and Holy Oils with Alchemy."
        actions={[
          {
            label: 'Open Craft',
            variant: ButtonVariant.PRIMARY,
            on_click: openCraftingCard,
          },
        ]}
      />
    );
  };

  const renderUsableItemView = () => {
    if (!itemToView) {
      return null;
    }

    return (
      <UsableItemDetailView
        item={itemToView}
        character_id={character_id}
        use_error={useError}
        use_success_message={useSuccessMessage}
        cache_error={cacheError}
        cache_success_message={cacheSuccessMessage}
        using_cache_slot_id={usingCacheSlotId}
        is_quantity_mode={detailQuantityMode}
        quantity={detailQuantity}
        legal_use_count={detailLegalUseCount}
        is_mutating={isMutating}
        on_close={handleCloseViewItem}
        on_use_cache={handleUseCurrencyCache}
        on_quantity_change={handleDetailQuantityChange}
        on_gem_scroll_activated={handleDetailGemScrollActivated}
        on_destroyed={handleAlchemyItemsDestroyed}
      />
    );
  };

  return (
    <>
      <div className="flex h-full flex-col overflow-hidden">
        {renderSearchAndFilters()}
        <div className="flex flex-col gap-2 px-4">
          <UsableItemActionFeedback
            error={cacheError}
            success_message={cacheSuccessMessage}
          />
          {renderDestroyMessage()}
          {renderDestroyAll()}
        </div>
        <div className="min-h-0 flex-1" aria-busy={loading}>
          <UsableItemsList
            items={data}
            on_scroll_to_end={handleInventoryScroll}
            on_item_clicked={handleViewItem}
            active_boons={activeBoons}
            using_slot_id={usingSlotId}
            character_id={character_id}
            on_use_one={(slotId) =>
              submitUseOne(slotId, UsableItemUseSource.LIST)
            }
            on_use_quantity={(slotId, quantity) =>
              submitUseQuantity(slotId, quantity, UsableItemUseSource.LIST)
            }
            on_use_all={(slotId) =>
              submitUseAll(slotId, UsableItemUseSource.LIST)
            }
            on_gem_scroll_activated={() =>
              handleGemScrollActivated(UsableItemUseSource.LIST)
            }
            using_cache_slot_id={usingCacheSlotId}
            on_use_cache={handleUseCurrencyCache}
            empty_state={renderEmptyState()}
          />
        </div>
      </div>
      <AnimatePresence mode="wait">{renderUsableItemView()}</AnimatePresence>
    </>
  );
};

export default UsableItems;
