import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import { AnimatePresence } from 'framer-motion';
import { debounce } from 'lodash';
import React, { ReactNode, useEffect, useMemo, useState } from 'react';

import { useInfiniteScroll } from '../../../../../utils/hooks/use-infinite-scroll';
import BaseQuestItemDefinition from '../../../../api-definitions/items/quest-item-definitions/base-quest-item-definition';
import { useManageQuestLogVisibility } from '../../../quests/hooks/use-manage-quest-log-visibility';
import { useCloseSidePeekEmitter } from '../../base/hooks/use-close-side-peek-emitter';
import GenericItemList from '../../components/items/generic-item-list';
import GenericItemProps from '../../components/items/types/generic-item-props';
import { CharacterInventoryApiUrls } from '../api/enums/character-inventory-api-urls';
import QuestItemDetailStack from '../inventory-item/quest-item-detail-stack';

import { GameDataError } from 'game-data/components/game-data-error';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import EmptyState from 'ui/empty-state/empty-state';
import Input from 'ui/input/input';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const QuestItems = ({
  character,
  on_switch_view,
}: GenericItemProps): ReactNode => {
  const [itemToView, setItemToView] = useState<BaseQuestItemDefinition | null>(
    null
  );
  const [searchInput, setSearchInput] = useState('');

  const { data, error, loading, searchText, setSearchText, onEndReached } =
    UsePaginatedApiHandler<BaseQuestItemDefinition>({
      url: CharacterInventoryApiUrls.CHARACTER_QUEST_ITEMS,
      urlParams: { character: character.id },
    });

  const { openQuestLog } = useManageQuestLogVisibility();
  const { closeSidePeek } = useCloseSidePeekEmitter();

  const { handleScroll: handleQuestItemsScroll } = useInfiniteScroll({
    on_end_reached: onEndReached,
  });

  const debouncedSetSearchText = useMemo(
    () => debounce((value: string) => setSearchText(value), 300),
    [setSearchText]
  );

  useEffect(() => {
    return () => {
      debouncedSetSearchText.cancel();
    };
  }, [debouncedSetSearchText]);

  const hasSearchText = searchText !== '';
  const hasNoQuestItems = data.length === 0 && !hasSearchText;

  const handleSearch = (value: string) => {
    setSearchInput(value);
    debouncedSetSearchText(value.trim());
  };

  const handleClearSearch = () => {
    debouncedSetSearchText.cancel();
    setSearchInput('');
    setSearchText('');
  };

  const handleOpenQuests = () => {
    closeSidePeek();
    openQuestLog();
  };

  const handleOnItemClick = (item_id: number) => {
    const foundItem = data.find((item) => item.item_id === item_id);

    if (!foundItem) {
      return;
    }

    setItemToView(foundItem);
  };

  const handleCloseQuestDetails = () => {
    setItemToView(null);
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

  const renderQuestItemView = () => {
    if (!itemToView) {
      return null;
    }

    return (
      <QuestItemDetailStack
        quest_item={itemToView}
        on_close={handleCloseQuestDetails}
      />
    );
  };

  const renderSearch = () => {
    if (hasNoQuestItems) {
      return null;
    }

    return (
      <div className="px-4 pt-2">
        <Input
          on_change={handleSearch}
          place_holder={'Search items'}
          aria_label="Search quest items"
          clearable
          value={searchInput}
        />
      </div>
    );
  };

  const renderEmptyState = () => {
    if (hasSearchText) {
      return (
        <EmptyState
          icon_class="fas fa-search"
          title={`No items match "${searchText}"`}
          text="Check the spelling, or clear the search to see all your quest items."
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
        icon_class="ra ra-key"
        title="No quest items yet"
        text="You get quest items by visiting locations and finishing quests. Some unlock new areas; others are used in later quests."
        actions={[
          {
            label: 'Open Quests',
            variant: ButtonVariant.PRIMARY,
            on_click: handleOpenQuests,
          },
        ]}
      />
    );
  };

  return (
    <>
      <div className="flex h-full flex-col overflow-hidden">
        <div className="flex justify-center p-4">
          <Button
            on_click={() => on_switch_view(true)}
            label="Inventory Items"
            variant={ButtonVariant.PRIMARY}
          />
        </div>
        <hr className="w-full border-t border-gray-300 dark:border-gray-600" />
        {renderSearch()}
        <div className="min-h-0 flex-1">
          <GenericItemList
            items={data}
            is_quest_items={true}
            on_scroll_to_end={handleQuestItemsScroll}
            on_click={handleOnItemClick}
            use_item_id
            empty_state={renderEmptyState()}
          />
        </div>
      </div>
      <AnimatePresence mode="wait">{renderQuestItemView()}</AnimatePresence>
    </>
  );
};

export default QuestItems;
