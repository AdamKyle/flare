import { debounce } from 'lodash';
import React, {
  ChangeEvent,
  ReactNode,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';

import CurrencyDisplay from '../../../../../../../../reusable-components/currency/currency-display';
import { CurrencyDisplayMode } from '../../../../../../../../reusable-components/currency/enums/currency-display-mode';
import { CurrencyType } from '../../../../../../../../reusable-components/currency/enums/currency-type';
import { useAlchemyItemsApi } from '../../alchemy/api/hooks/use-alchemy-items-api';
import AlchemyItemOption from '../../alchemy/components/alchemy-item-option';
import { AlchemyBagCapacityDefinition } from '../api/definitions/alchemy-amount-preview-definition';
import { useAlchemyAmountPreview } from '../api/hooks/use-alchemy-amount-preview';
import { useStartBatchCrafting } from '../api/hooks/use-start-batch-crafting';
import BatchCraftingScreenManager from '../component-mapping/batch-crafting-screen-manager';
import {
  BatchCraftingDisposition,
  isBatchCraftingDisposition,
} from '../enums/batch-crafting-disposition';
import { BatchCraftingScreenNames } from '../enums/batch-crafting-screen-names';
import { dispositionLabel } from '../utils/batch-crafting-labels';
import { buildAlchemyAmountRequest } from '../utils/build-alchemy-amount-request';

import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';
import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';
import IndeterminateProgressBar from 'ui/progress/indeterminate-progress-bar';

const PREVIEW_DEBOUNCE_MS = 300;

const DISPOSITION_OPTIONS: DropdownItem[] = [
  BatchCraftingDisposition.KEEP,
  BatchCraftingDisposition.DESTROY,
  BatchCraftingDisposition.LIST,
  BatchCraftingDisposition.USE_NOW,
].map((disposition) => ({
  label: dispositionLabel(disposition),
  value: disposition,
}));

const AlchemyAmountScreen = (): ReactNode => {
  const { gameData } = useGameData();
  const characterId = gameData?.character?.id ?? 0;
  const navigation = BatchCraftingScreenManager.useScreenNavigation();

  const [disposition, setDisposition] = useState<DropdownItem | null>(null);
  const [selectedItem, setSelectedItem] = useState<DropdownItem | null>(null);
  const [amountText, setAmountText] = useState('1');
  const [listingPriceText, setListingPriceText] = useState('');

  const {
    items: itemOptions,
    loadedItems,
    loading,
    isLoadingMore,
    canLoadMore,
    onEndReached,
    searchText,
    setSearchText,
  } = useAlchemyItemsApi({ character_id: characterId });

  const {
    preview,
    loading: previewLoading,
    error: previewError,
    fetchPreview,
    clearPreview,
  } = useAlchemyAmountPreview(characterId);
  const {
    starting,
    error: startError,
    start,
  } = useStartBatchCrafting(characterId);

  const dispositionValue = disposition?.value;
  const selectedDisposition = isBatchCraftingDisposition(dispositionValue)
    ? dispositionValue
    : null;

  const request = useMemo(
    () =>
      buildAlchemyAmountRequest({
        selectedItem,
        amountText,
        disposition: selectedDisposition,
        listingPriceText,
      }),
    [selectedItem, amountText, selectedDisposition, listingPriceText]
  );

  const debouncedFetchRef = useRef<ReturnType<typeof debounce> | null>(null);

  useEffect(() => {
    debouncedFetchRef.current?.cancel();
    clearPreview();

    if (!request) {
      return;
    }

    const debouncedFetch = debounce(() => {
      void fetchPreview(request);
    }, PREVIEW_DEBOUNCE_MS);

    debouncedFetchRef.current = debouncedFetch;
    debouncedFetch();

    return () => {
      debouncedFetch.cancel();
    };
  }, [request, fetchPreview, clearPreview]);

  const canStart =
    request !== null &&
    preview !== null &&
    !previewLoading &&
    preview.blockers.length === 0 &&
    !starting;

  const handleStart = async () => {
    if (!request) {
      return;
    }

    const started = await start(request);

    if (started) {
      navigation.resetTo(BatchCraftingScreenNames.RUNNING, {});
    }
  };

  const handleListingPriceChange = (event: ChangeEvent<HTMLInputElement>) => {
    setListingPriceText(event.target.value);
  };

  const handleAmountChange = (event: ChangeEvent<HTMLInputElement>) => {
    setAmountText(event.target.value);
  };

  const renderAlchemyBagCapacity = (
    capacity: AlchemyBagCapacityDefinition | null
  ): ReactNode => {
    if (!capacity) {
      return null;
    }

    return (
      <>
        <dt className="text-gray-700 dark:text-gray-400">
          Alchemy Bag Capacity
        </dt>
        <dd>
          {capacity.current} / {capacity.max}
        </dd>
      </>
    );
  };

  const renderListingPrice = (): ReactNode => {
    if (selectedDisposition !== BatchCraftingDisposition.LIST) {
      return null;
    }

    return (
      <div>
        <label
          htmlFor="alchemy-amount-listing-price"
          className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300"
        >
          Listing Price
        </label>
        <input
          id="alchemy-amount-listing-price"
          type="number"
          min={1}
          value={listingPriceText}
          onChange={handleListingPriceChange}
          className="focus:ring-danube-500 dark:focus:ring-danube-300 w-full rounded-md border border-gray-500 bg-white p-2 text-gray-900 focus:ring-2 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
        />
      </div>
    );
  };

  const renderItemOption = (option: DropdownItem): ReactNode => {
    const alchemyItem = loadedItems.find((item) => item.id === option.value);

    if (!alchemyItem) {
      return option.label;
    }

    return <AlchemyItemOption item={alchemyItem} />;
  };

  const renderPreview = () => {
    if (previewLoading) {
      return (
        <IndeterminateProgressBar
          label="Updating preview"
          variant={ProgressBarVariant.PRIMARY}
        />
      );
    }

    if (previewError) {
      return <Alert variant={AlertVariant.DANGER}>{previewError}</Alert>;
    }

    if (!preview) {
      return null;
    }

    return (
      <dl className="grid grid-cols-2 gap-x-3 gap-y-1 text-sm">
        <dt className="text-gray-700 dark:text-gray-400">
          Gold Dust Cost Each
        </dt>
        <dd>
          <CurrencyDisplay
            currency={CurrencyType.GOLD_DUST}
            amount={preview.gold_dust_cost_each}
            display_mode={CurrencyDisplayMode.EXACT}
            show_label={false}
          />
        </dd>
        <dt className="text-gray-700 dark:text-gray-400">Shards Cost Each</dt>
        <dd>
          <CurrencyDisplay
            currency={CurrencyType.SHARDS}
            amount={preview.shards_cost_each}
            display_mode={CurrencyDisplayMode.EXACT}
            show_label={false}
          />
        </dd>
        <dt className="text-gray-700 dark:text-gray-400">
          Total Gold Dust Cost
        </dt>
        <dd>
          <CurrencyDisplay
            currency={CurrencyType.GOLD_DUST}
            amount={preview.total_gold_dust_cost}
            display_mode={CurrencyDisplayMode.EXACT}
            show_label={false}
          />
        </dd>
        <dt className="text-gray-700 dark:text-gray-400">Total Shards Cost</dt>
        <dd>
          <CurrencyDisplay
            currency={CurrencyType.SHARDS}
            amount={preview.total_shards_cost}
            display_mode={CurrencyDisplayMode.EXACT}
            show_label={false}
          />
        </dd>
        <dt className="text-gray-700 dark:text-gray-400">
          Gold Dust Available
        </dt>
        <dd>
          <CurrencyDisplay
            currency={CurrencyType.GOLD_DUST}
            amount={preview.gold_dust_available}
            display_mode={CurrencyDisplayMode.BALANCE}
            show_label={false}
          />
        </dd>
        <dt className="text-gray-700 dark:text-gray-400">Shards Available</dt>
        <dd>
          <CurrencyDisplay
            currency={CurrencyType.SHARDS}
            amount={preview.shards_available}
            display_mode={CurrencyDisplayMode.BALANCE}
            show_label={false}
          />
        </dd>
        {renderAlchemyBagCapacity(preview.alchemy_bag_capacity)}
        {preview.blockers.map((blocker) => (
          <dd key={blocker} className="col-span-2">
            <Alert variant={AlertVariant.DANGER}>{blocker}</Alert>
          </dd>
        ))}
      </dl>
    );
  };

  return (
    <div className="space-y-4">
      <h3 className="text-lg font-semibold">Alchemy Amount</h3>

      <fieldset>
        <legend
          id="alchemy-amount-disposition-legend"
          className="mb-1 text-sm font-medium text-gray-700 dark:text-gray-300"
        >
          Disposition
        </legend>
        <Dropdown
          aria_labelled_by="alchemy-amount-disposition-legend"
          items={DISPOSITION_OPTIONS}
          on_select={setDisposition}
          pre_selected_item={disposition ?? undefined}
          selection_placeholder="Select a disposition"
        />
      </fieldset>

      {renderListingPrice()}

      <fieldset>
        <legend
          id="alchemy-amount-item-legend"
          className="mb-1 text-sm font-medium text-gray-700 dark:text-gray-300"
        >
          Alchemy Item
        </legend>
        <Dropdown
          aria_labelled_by="alchemy-amount-item-legend"
          items={itemOptions}
          on_select={setSelectedItem}
          pre_selected_item={selectedItem ?? undefined}
          selection_placeholder="Select an Alchemy item"
          searchable
          search_value={searchText}
          on_search={setSearchText}
          can_load_more={canLoadMore}
          is_loading_more={isLoadingMore}
          on_end_reached={onEndReached}
          empty_message={
            loading ? 'Loading Alchemy items...' : 'No Alchemy items found.'
          }
          search_placeholder="Search Alchemy items"
          render_item_content={renderItemOption}
        />
      </fieldset>

      <div>
        <label
          htmlFor="alchemy-amount"
          className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300"
        >
          Amount
        </label>
        <input
          id="alchemy-amount"
          type="number"
          min={1}
          max={2000}
          step={1}
          value={amountText}
          onChange={handleAmountChange}
          className="focus:ring-danube-500 dark:focus:ring-danube-300 w-full rounded-md border border-gray-500 bg-white p-2 text-gray-900 focus:ring-2 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
        />
      </div>

      {renderPreview()}

      {startError && <Alert variant={AlertVariant.DANGER}>{startError}</Alert>}

      <Button
        label="Batch Craft"
        variant={ButtonVariant.SUCCESS}
        additional_css="w-full"
        disabled={!canStart}
        on_click={handleStart}
      />

      <Button
        label="Back"
        variant={ButtonVariant.PRIMARY}
        additional_css="w-full"
        on_click={() => navigation.pop()}
      />
    </div>
  );
};

export default AlchemyAmountScreen;
