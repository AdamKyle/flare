import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import { AnimatePresence } from 'framer-motion';
import { debounce } from 'lodash';
import React, { ReactNode, useEffect, useMemo, useState } from 'react';

import SellGemsActions from './components/sell-gems-actions';
import GemDetails from './gem-details';
import GemList from './gem-list';
import GemBagProps from './types/gem-bag-props';
import { useInfiniteScroll } from '../../../../../utils/hooks/use-infinite-scroll';
import CharacterGemBagSlotDefinition from '../../../../api-definitions/gems/character-gem-bag-slot-definition';
import { CharacterInventoryApiUrls } from '../api/enums/character-inventory-api-urls';
import InventoryStackBody from '../components/inventory-stack-body';
import { useOpenGameCardFromInventory } from '../hooks/use-open-game-card-from-inventory';

import { GameDataError } from 'game-data/components/game-data-error';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import { StackedCardContentMode } from 'ui/cards/enums/stacked-card-content-mode';
import StackedCard from 'ui/cards/stacked-card';
import EmptyState from 'ui/empty-state/empty-state';
import Input from 'ui/input/input';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const GemBag = ({ character_id, initial_gem }: GemBagProps) => {
  const [gemToView, setGemToView] =
    useState<CharacterGemBagSlotDefinition | null>(initial_gem ?? null);
  const [soldMessage, setSoldMessage] = useState<string | null>(null);
  const [searchInput, setSearchInput] = useState('');

  const {
    data,
    error,
    loading,
    searchText,
    setSearchText,
    onEndReached,
    setRefresh,
  } = UsePaginatedApiHandler<CharacterGemBagSlotDefinition>({
    url: CharacterInventoryApiUrls.CHARACTER_GEM_BAG,
    urlParams: { character: character_id },
  });

  const { openCraftingCard } = useOpenGameCardFromInventory();

  const hasSearchText = searchText !== '';
  const hasNoGems = data.length === 0 && !hasSearchText;

  useEffect(() => {
    if (!initial_gem) {
      return;
    }

    setGemToView(initial_gem);
  }, [initial_gem]);

  const debouncedSetSearchText = useMemo(
    () => debounce((value: string) => setSearchText(value), 300),
    [setSearchText]
  );

  useEffect(() => {
    return () => {
      debouncedSetSearchText.cancel();
    };
  }, [debouncedSetSearchText]);

  const handleSearch = (value: string) => {
    setSearchInput(value);
    debouncedSetSearchText(value.trim());
  };

  const handleClearSearch = () => {
    debouncedSetSearchText.cancel();
    setSearchInput('');
    setSearchText('');
  };

  const { handleScroll: handleGemBagScroll } = useInfiniteScroll({
    on_end_reached: onEndReached,
  });

  const handleViewGem = (slotId: number) => {
    const foundGem = data.find((gem) => gem.slot_id === slotId);

    if (!foundGem) {
      return;
    }

    setGemToView(foundGem);
  };

  const handleCloseGemView = () => {
    setGemToView(null);
  };

  const handleGemsSold = (successMessage: string): void => {
    setSoldMessage(successMessage);
    setGemToView(null);
    setRefresh((previousValue) => !previousValue);
  };

  const handleCloseSoldMessage = (): void => {
    setSoldMessage(null);
  };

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

  const renderSoldMessage = (): ReactNode => {
    if (soldMessage === null) {
      return null;
    }

    return (
      <Alert
        variant={AlertVariant.SUCCESS}
        closable
        on_close={handleCloseSoldMessage}
      >
        {soldMessage}
      </Alert>
    );
  };

  const renderSellAll = (): ReactNode => {
    if (data.length === 0) {
      return null;
    }

    return (
      <SellGemsActions
        character_id={character_id}
        gem_bag_slot_id={null}
        gem_name={null}
        on_sold={handleGemsSold}
      />
    );
  };

  const renderSearch = (): ReactNode => {
    if (hasNoGems) {
      return null;
    }

    return (
      <div className="px-4 pt-2">
        <Input
          on_change={handleSearch}
          place_holder={'Search gems'}
          aria_label="Search gems"
          value={searchInput}
          clearable
        />
      </div>
    );
  };

  const renderEmptyState = (): ReactNode => {
    if (hasSearchText) {
      return (
        <EmptyState
          icon_class="fas fa-search"
          title={`No gems match "${searchText}"`}
          text="Check the spelling, or clear the search to see all your gems."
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

    return (
      <EmptyState
        icon_class="ra ra-gem"
        title="No gems yet"
        text="Craft gems, then socket them into your gear for elemental immunity and elemental attacks."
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

  const renderGemView = () => {
    if (!gemToView) {
      return null;
    }

    return (
      <StackedCard
        on_close={handleCloseGemView}
        aria_label="Gem Details"
        content_mode={StackedCardContentMode.FULL_BLEED}
      >
        <InventoryStackBody>
          <GemDetails gem={gemToView} />
          <div className="px-4 pt-4">
            <SellGemsActions
              character_id={character_id}
              gem_bag_slot_id={gemToView.slot_id}
              gem_name={gemToView.name}
              on_sold={handleGemsSold}
            />
          </div>
        </InventoryStackBody>
      </StackedCard>
    );
  };

  return (
    <div className="relative flex h-full flex-col overflow-hidden">
      {renderSearch()}
      <div className="flex flex-col gap-2 px-4 pt-2">
        {renderSoldMessage()}
        {renderSellAll()}
      </div>
      <div className="min-h-0 flex-1">
        <GemList
          gems={data}
          on_scroll_to_end={handleGemBagScroll}
          on_view_gem={handleViewGem}
          empty_state={renderEmptyState()}
        />
      </div>
      <AnimatePresence mode="wait">{renderGemView()}</AnimatePresence>
    </div>
  );
};

export default GemBag;
