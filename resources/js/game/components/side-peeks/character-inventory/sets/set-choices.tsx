import UsePaginatedApiHandler from 'api-handler/hooks/use-paginated-api-handler';
import React, { useEffect, useMemo } from 'react';

import SetOptionDefinition from './definitions/set-options-definition';
import SetChoicesProps from './types/set-choices-props';
import { CharacterInventoryApiUrls } from '../api/enums/character-inventory-api-urls';

import { GameDataError } from 'game-data/components/game-data-error';

import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const SetChoices = ({
  character_id,
  on_set_change,
  on_set_selection_clear,
  on_preselected_set_resolved,
  set_equipped_set_name,
  dont_show_equipped_set,
  dont_show_batch_crafting_set,
  initial_set_id,
  initial_set_name,
}: SetChoicesProps) => {
  const { data, error, loading, canLoadMore, isLoadingMore, onEndReached } =
    UsePaginatedApiHandler<SetOptionDefinition>({
      url: CharacterInventoryApiUrls.CHARACTER_SET_CHOICES,
      urlParams: { character: character_id },
    });

  const setOptions = useMemo((): DropdownItem[] => {
    return data
      .filter((set) => !dont_show_equipped_set || !set.equipped)
      .filter(
        (set) => !dont_show_batch_crafting_set || !set.is_batch_crafting_set
      )
      .map((set: SetOptionDefinition) => ({
        label: set.name,
        value: set.set_id,
      }));
  }, [data, dont_show_equipped_set, dont_show_batch_crafting_set]);

  const preSelectedSetOption = useMemo((): DropdownItem | undefined => {
    const equippedSet = data.find((set: SetOptionDefinition) => set.equipped);

    if (!equippedSet) {
      return undefined;
    }

    return { label: equippedSet.name, value: equippedSet.set_id };
  }, [data]);

  const initialSetOption = useMemo((): DropdownItem | undefined => {
    if (!initial_set_id || !initial_set_name) {
      return undefined;
    }

    return { label: initial_set_name, value: initial_set_id };
  }, [initial_set_id, initial_set_name]);

  const preselectedSet = useMemo((): SetOptionDefinition | null => {
    if (initial_set_id) {
      return data.find((set) => set.set_id === initial_set_id) ?? null;
    }

    if (!set_equipped_set_name) {
      return null;
    }

    return data.find((set) => set.equipped) ?? data[0] ?? null;
  }, [data, initial_set_id, set_equipped_set_name]);

  useEffect(() => {
    if (!on_preselected_set_resolved || preselectedSet === null) {
      return;
    }

    on_preselected_set_resolved(preselectedSet);
  }, [preselectedSet, on_preselected_set_resolved]);

  const setPreSelectedOption = () => {
    if (initialSetOption) {
      return initialSetOption;
    }

    if (!set_equipped_set_name) {
      return undefined;
    }

    return preSelectedSetOption ?? setOptions[0];
  };

  const handleSetSelection = (selectedOption: DropdownItem) => {
    const selectedSet = data.find((set) => set.set_id === selectedOption.value);

    if (!selectedSet) {
      return;
    }

    on_set_change(selectedSet);
  };

  const handleClearSection = () => {
    on_set_selection_clear();
  };

  if (error) {
    return <GameDataError />;
  }

  if (loading) {
    return <InfiniteLoader />;
  }

  return (
    <Dropdown
      items={setOptions}
      on_select={handleSetSelection}
      on_clear={handleClearSection}
      on_end_reached={onEndReached}
      can_load_more={canLoadMore}
      is_loading_more={isLoadingMore}
      selection_placeholder="Select a set"
      pre_selected_item={setPreSelectedOption()}
    />
  );
};

export default SetChoices;
