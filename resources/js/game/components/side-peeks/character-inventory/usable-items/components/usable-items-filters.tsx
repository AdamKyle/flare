import React, { ReactNode } from 'react';

import { UsableItemsFiltersProps } from './types/usable-items-filters-props';
import { UsableItemFilter } from '../enums/usable-item-filter';
import {
  usableItemFilterOptions,
  usableItemScrollFilterOptions,
} from '../utils/usable-item-filter-options';

import Dropdown from 'ui/drop-down/drop-down';

const UsableItemsFilters = ({
  activeFilter,
  scrollFilter,
  selectFilter,
  selectScrollFilter,
  clearFilters,
}: UsableItemsFiltersProps): ReactNode => {
  const selectedScrollFilter =
    usableItemScrollFilterOptions.find(
      (option) => option.value === scrollFilter
    ) ?? usableItemScrollFilterOptions[0];

  const renderScrollFilter = () => {
    if (activeFilter !== UsableItemFilter.SCROLLS) {
      return null;
    }

    return (
      <Dropdown
        items={usableItemScrollFilterOptions}
        pre_selected_item={selectedScrollFilter}
        selection_placeholder="Scroll type"
        on_select={selectScrollFilter}
      />
    );
  };

  return (
    <div className="mt-4 flex flex-col gap-2 px-4 pb-4">
      <Dropdown
        items={usableItemFilterOptions}
        selection_placeholder="Filter items by"
        on_select={selectFilter}
        on_clear={clearFilters}
      />
      {renderScrollFilter()}
    </div>
  );
};

export default UsableItemsFilters;
