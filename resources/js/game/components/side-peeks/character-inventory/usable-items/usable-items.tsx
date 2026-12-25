import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import { AnimatePresence } from 'framer-motion';
import { debounce } from 'lodash';
import React, { useCallback, useEffect, useMemo, useState } from 'react';

import { useUseAlchemyItemApi } from './api/hooks/use-use-alchemy-item-api';
import { useUseCurrencyCacheApi } from './api/hooks/use-use-currency-cache-api';
import { useUseManyAlchemyItemsApi } from './api/hooks/use-use-many-alchemy-items-api';
import CurrencyCacheUsableItemAction from './components/currency-cache-usable-item-action';
import DestroyAlchemyActions from './components/destroy-alchemy-actions';
import GemScrollUsableItemAction from './components/gem-scroll-usable-item-action';
import SpecialUsableItemGuidance from './components/special-usable-item-guidance';
import UsableItemsProps from './types/usable-items-props';
import UsableItem from './usable-item';
import {
  isSelfUseAlchemyBoonItem,
  resolveAlchemyLegalUseCount,
} from './utils/resolve-alchemy-legal-use-count';
import { useInfiniteScroll } from '../../../../../utils/hooks/use-infinite-scroll';
import BaseUsableItemDefinition from '../../../../api-definitions/items/usable-item-definitions/base-usable-item-definition';
import UsableItemsList from '../../components/items/usable-items-list';
import { CharacterInventoryApiUrls } from '../api/enums/character-inventory-api-urls';
import InventoryStackBody from '../components/inventory-stack-body';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import { StackedCardContentMode } from 'ui/cards/enums/stacked-card-content-mode';
import StackedCard from 'ui/cards/stacked-card';
import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';
import NumberField from 'ui/forms/number-field';
import Input from 'ui/input/input';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import { useSidePeekOptions } from 'ui/side-peek/options/hooks/use-side-peek-options';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const SCROLL_SUBFILTERS: DropdownItem[] = [
  { label: 'All Scrolls', value: 'scrolls' },
  { label: 'XP Scrolls', value: 'xp-scrolls' },
  { label: 'Currency Scrolls', value: 'currency-scrolls' },
  { label: 'Item Scrolls', value: 'item-scrolls' },
];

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
  const [mutationSource, setMutationSource] = useState<
    'list' | 'detail' | null
  >(null);
  const [detailQuantityMode, setDetailQuantityMode] = useState(false);
  const [detailQuantity, setDetailQuantity] = useState(1);
  const [activeFilter, setActiveFilter] = useState<string | null>(
    initial_filter ?? null
  );
  const [scrollSubfilter, setScrollSubfilter] = useState<string>('scrolls');
  const [destroyMessage, setDestroyMessage] = useState<string | null>(null);

  const {
    data,
    error,
    loading,
    setSearchText,
    setFilters,
    onEndReached,
    setRefresh,
  } = UsePaginatedApiHandler<BaseUsableItemDefinition>({
    url: CharacterInventoryApiUrls.CHARACTER_USABLE_ITEMS,
    urlParams: { character: character_id },
    initialSearchText: initial_search_text,
  });

  useEffect(() => {
    if (!initial_filter) {
      return;
    }

    setFilters({ [initial_filter]: true });
  }, [initial_filter, setFilters]);

  const handleUseSuccess = useCallback((): void => {
    setRefresh((previousValue) => !previousValue);

    if (mutationSource === 'detail') {
      setItemToView(null);
    }

    setDetailQuantityMode(false);
    setDetailQuantity(1);
    setMutationSource(null);
  }, [mutationSource, setRefresh]);

  const handleGemScrollActivated = (source: 'list' | 'detail'): void => {
    setRefresh((previousValue) => !previousValue);

    if (source === 'detail') {
      setItemToView(null);
    }

    setDetailQuantityMode(false);
    setDetailQuantity(1);
  };

  const {
    using,
    error: useError,
    successMessage: useSuccessMessage,
    useAlchemyItem: submitAlchemyItemUse,
  } = useUseAlchemyItemApi({
    characterId: character_id,
    onSuccess: handleUseSuccess,
  });

  const {
    using: usingMany,
    error: useManyError,
    useManyItems: submitManyItemsUse,
  } = useUseManyAlchemyItemsApi({
    characterId: character_id,
    onSuccess: handleUseSuccess,
  });

  const handleCurrencyCacheUsed = (): void => {
    setRefresh((previousValue) => !previousValue);
    setItemToView(null);
  };

  const {
    usingSlotId: usingCacheSlotId,
    error: cacheError,
    successMessage: cacheSuccessMessage,
    useCurrencyCache: submitCurrencyCacheUse,
  } = useUseCurrencyCacheApi({
    characterId: character_id,
    onSuccess: handleCurrencyCacheUsed,
  });

  const [actingSlotId, setActingSlotId] = useState<number | null>(null);

  useEffect(() => {
    if (!initial_item) {
      return;
    }

    setItemToView(initial_item);
  }, [initial_item]);

  useEffect(() => {
    setDetailQuantityMode(false);
    setDetailQuantity(1);
  }, [itemToView?.slot_id]);

  const debouncedSetSearchText = useMemo(
    () => debounce((value: string) => setSearchText(value), 300),
    [setSearchText]
  );

  useEffect(() => {
    return () => {
      debouncedSetSearchText.cancel();
    };
  }, [debouncedSetSearchText]);

  const onSearch = (value: string) => {
    debouncedSetSearchText(value.trim());
  };

  const onViewItem = (itemId: number) => {
    const foundItem = data.find((item) => item.item_id === itemId);

    if (!foundItem) {
      return;
    }

    setItemToView(foundItem);
  };

  const onCloseViewItem = () => {
    setItemToView(null);
    setDetailQuantityMode(false);
    setDetailQuantity(1);
  };

  const { handleScroll: handleInventoryScroll } = useInfiniteScroll({
    on_end_reached: onEndReached,
  });

  const handleFilterChange = (dropDownValue: DropdownItem) => {
    const value = String(dropDownValue.value);

    setActiveFilter(value);

    if (value === 'scrolls') {
      setScrollSubfilter('scrolls');
      setFilters({ scrolls: true });

      return;
    }

    setFilters({ [value]: true });
  };

  const handleScrollSubfilterChange = (dropDownValue: DropdownItem) => {
    const value = String(dropDownValue.value);

    setScrollSubfilter(value);
    setFilters({ [value]: true });
  };

  const handleClearFilters = () => {
    setActiveFilter(null);
    setScrollSubfilter('scrolls');
    setFilters({});
  };

  const handleUseOne = useCallback(
    (slotId: number, source: 'list' | 'detail'): void => {
      setActingSlotId(slotId);
      setMutationSource(source);
      void submitAlchemyItemUse(slotId, false);
    },
    [submitAlchemyItemUse]
  );

  const handleUseAll = useCallback(
    (slotId: number, source: 'list' | 'detail'): void => {
      setActingSlotId(slotId);
      setMutationSource(source);
      void submitAlchemyItemUse(slotId, true);
    },
    [submitAlchemyItemUse]
  );

  const handleUseQuantity = useCallback(
    (slotId: number, quantity: number, source: 'list' | 'detail'): void => {
      setActingSlotId(slotId);
      setMutationSource(source);
      void submitManyItemsUse(Array(quantity).fill(slotId));
    },
    [submitManyItemsUse]
  );

  const usingSlotId = using || usingMany ? actingSlotId : null;

  const detailLegalUseCount = itemToView
    ? resolveAlchemyLegalUseCount(itemToView, activeBoons, new Date())
    : 0;

  const detailOptions: SidePeekOptionDefinition[] = useMemo(() => {
    if (
      !itemToView ||
      itemToView.slot_id === null ||
      !isSelfUseAlchemyBoonItem(itemToView)
    ) {
      return [];
    }

    const slotId = itemToView.slot_id;
    const isMutating = using || usingMany;

    if (!itemToView.can_stack) {
      if (detailLegalUseCount < 1) {
        return [];
      }

      return [
        {
          id: 'use-item',
          label: 'Use Item',
          loading_label: 'Using Item...',
          variant: ButtonVariant.ALCHEMY,
          loading: isMutating,
          on_click: () => handleUseOne(slotId, 'detail'),
        },
      ];
    }

    if (itemToView.amount === 1) {
      if (detailLegalUseCount !== 1) {
        return [];
      }

      return [
        {
          id: 'use-item',
          label: 'Use Item',
          loading_label: 'Using Item...',
          variant: ButtonVariant.ALCHEMY,
          loading: isMutating,
          on_click: () => handleUseOne(slotId, 'detail'),
        },
      ];
    }

    if (detailQuantityMode) {
      return [
        {
          id: 'use-quantity',
          label: `Use ${detailQuantity}`,
          loading_label: `Using ${detailQuantity}...`,
          variant: ButtonVariant.ALCHEMY,
          loading: isMutating,
          on_click: () => handleUseQuantity(slotId, detailQuantity, 'detail'),
        },
        {
          id: 'cancel-quantity',
          label: 'Cancel',
          variant: ButtonVariant.DANGER,
          disabled: isMutating,
          on_click: () => {
            setDetailQuantityMode(false);
            setDetailQuantity(1);
          },
        },
      ];
    }

    const options: SidePeekOptionDefinition[] = [];

    if (detailLegalUseCount >= 1) {
      options.push({
        id: 'use-x',
        label: 'Use X',
        variant: ButtonVariant.ALCHEMY,
        disabled: isMutating,
        on_click: () => {
          setDetailQuantity(1);
          setDetailQuantityMode(true);
        },
      });
    }

    if (detailLegalUseCount === itemToView.amount && itemToView.amount > 1) {
      options.push({
        id: 'use-all',
        label: 'Use All',
        loading_label: 'Using All...',
        variant: ButtonVariant.ALCHEMY,
        loading: isMutating,
        on_click: () => handleUseAll(slotId, 'detail'),
      });
    }

    return options;
  }, [
    itemToView,
    detailLegalUseCount,
    detailQuantityMode,
    detailQuantity,
    using,
    usingMany,
    handleUseOne,
    handleUseAll,
    handleUseQuantity,
  ]);

  useSidePeekOptions(detailOptions);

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

  const handleDetailQuantityChange = (value: string): void => {
    const parsedQuantity = Number(value);

    if (!Number.isFinite(parsedQuantity) || !Number.isInteger(parsedQuantity)) {
      setDetailQuantity(1);

      return;
    }

    setDetailQuantity(
      Math.min(Math.max(parsedQuantity, 1), Math.max(detailLegalUseCount, 1))
    );
  };

  const handleAlchemyItemsDestroyed = (successMessage: string): void => {
    setDestroyMessage(successMessage);
    setItemToView(null);
    setRefresh((previousValue) => !previousValue);
  };

  const handleCloseDestroyMessage = (): void => {
    setDestroyMessage(null);
  };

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

  const renderDestroyItem = () => {
    if (
      !itemToView ||
      itemToView.slot_id === null ||
      itemToView.currency_cache_type !== null
    ) {
      return null;
    }

    return (
      <DestroyAlchemyActions
        character_id={character_id}
        slot_id={itemToView.slot_id}
        item_name={itemToView.name}
        on_destroyed={handleAlchemyItemsDestroyed}
      />
    );
  };

  const renderDetailQuantityControl = () => {
    if (!detailQuantityMode || !itemToView || itemToView.slot_id === null) {
      return null;
    }

    return (
      <NumberField
        id={`detail-use-quantity-${itemToView.slot_id}`}
        label="Use quantity"
        value={String(detailQuantity)}
        on_change={handleDetailQuantityChange}
        min={1}
        max={detailLegalUseCount}
        disabled={using || usingMany}
      />
    );
  };

  const renderGemScrollAction = () => {
    if (!itemToView || itemToView.slot_id === null) {
      return null;
    }

    if (itemToView.gem_scroll_type === null) {
      return null;
    }

    return (
      <GemScrollUsableItemAction
        item={itemToView}
        character_id={character_id}
        on_activated={() => handleGemScrollActivated('detail')}
      />
    );
  };

  const handleUseCurrencyCache = (slotId: number): void => {
    void submitCurrencyCacheUse(slotId);
  };

  const renderCurrencyCacheFeedback = () => {
    if (!cacheError && !cacheSuccessMessage) {
      return null;
    }

    return (
      <Alert variant={cacheError ? AlertVariant.DANGER : AlertVariant.SUCCESS}>
        {cacheError ?? cacheSuccessMessage}
      </Alert>
    );
  };

  const renderCurrencyCacheAction = () => {
    if (
      !itemToView ||
      itemToView.slot_id === null ||
      itemToView.currency_cache_type === null ||
      itemToView.cache_amount === null
    ) {
      return null;
    }

    const slotId = itemToView.slot_id;

    return (
      <CurrencyCacheUsableItemAction
        currency_cache_type={itemToView.currency_cache_type}
        cache_amount={itemToView.cache_amount}
        is_using={usingCacheSlotId === slotId}
        on_use={() => handleUseCurrencyCache(slotId)}
      />
    );
  };

  const renderUseFeedback = () => {
    const useFailure = useError ?? useManyError;

    if (!useFailure && !useSuccessMessage) {
      return null;
    }

    return (
      <Alert variant={useFailure ? AlertVariant.DANGER : AlertVariant.SUCCESS}>
        {useFailure ?? useSuccessMessage}
      </Alert>
    );
  };

  const renderScrollSubfilter = () => {
    if (activeFilter !== 'scrolls') {
      return null;
    }

    return (
      <Dropdown
        items={SCROLL_SUBFILTERS}
        pre_selected_item={
          SCROLL_SUBFILTERS.find(
            (subfilter) => subfilter.value === scrollSubfilter
          ) ?? SCROLL_SUBFILTERS[0]
        }
        selection_placeholder={'Scroll type'}
        on_select={handleScrollSubfilterChange}
      />
    );
  };

  const renderUsableItemView = () => {
    if (!itemToView) {
      return null;
    }

    const isSpecialItem =
      itemToView.holy_level !== null || itemToView.damages_kingdoms;

    return (
      <StackedCard
        on_close={onCloseViewItem}
        aria_label="Usable Item Details"
        content_mode={StackedCardContentMode.FULL_BLEED}
      >
        <InventoryStackBody>
          <div className="flex flex-col gap-3 px-4">
            <UsableItem item={itemToView} />
            {renderUseFeedback()}
            {isSpecialItem && <SpecialUsableItemGuidance item={itemToView} />}
            {renderGemScrollAction()}
            {renderCurrencyCacheFeedback()}
            {renderCurrencyCacheAction()}
            {renderDetailQuantityControl()}
            {renderDestroyItem()}
          </div>
        </InventoryStackBody>
      </StackedCard>
    );
  };

  return (
    <>
      <div className="flex h-full flex-col overflow-hidden">
        <div className="px-4 pt-4">
          <Input
            on_change={onSearch}
            place_holder={'Search items'}
            default_value={initial_search_text ?? null}
            clearable
          />
        </div>
        <div className="mt-4 flex flex-col gap-2 px-4 pb-4">
          <Dropdown
            items={[
              { label: 'Increase Stats', value: 'increase-stats' },
              { label: 'Effects Skills', value: 'effects-skills' },
              {
                label: 'Effects Base Modifiers',
                value: 'effects-base-modifiers',
              },
              { label: 'Damages Kingdoms', value: 'damages-kingdoms' },
              { label: 'Holy Oils', value: 'holy-oils' },
              { label: 'Scrolls', value: 'scrolls' },
            ]}
            selection_placeholder={'Filter items by'}
            on_select={handleFilterChange}
            on_clear={handleClearFilters}
          />
          {renderScrollSubfilter()}
        </div>
        <div className="flex flex-col gap-2 px-4">
          {renderCurrencyCacheFeedback()}
          {renderDestroyMessage()}
          {renderDestroyAll()}
        </div>
        <div className="min-h-0 flex-1" aria-busy={loading}>
          <UsableItemsList
            items={data}
            on_scroll_to_end={handleInventoryScroll}
            on_item_clicked={onViewItem}
            active_boons={activeBoons}
            using_slot_id={usingSlotId}
            character_id={character_id}
            on_use_one={(slotId) => handleUseOne(slotId, 'list')}
            on_use_quantity={(slotId, quantity) =>
              handleUseQuantity(slotId, quantity, 'list')
            }
            on_use_all={(slotId) => handleUseAll(slotId, 'list')}
            on_gem_scroll_activated={() => handleGemScrollActivated('list')}
            using_cache_slot_id={usingCacheSlotId}
            on_use_cache={handleUseCurrencyCache}
          />
        </div>
      </div>
      <AnimatePresence mode="wait">{renderUsableItemView()}</AnimatePresence>
    </>
  );
};

export default UsableItems;
