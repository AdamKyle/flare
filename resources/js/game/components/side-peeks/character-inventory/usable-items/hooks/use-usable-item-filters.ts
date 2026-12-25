import { useState } from 'react';

import UseUsableItemFiltersDefinition from './definitions/use-usable-item-filters-definition';
import UseUsableItemFiltersParams from './definitions/use-usable-item-filters-params';
import { UsableItemFilter } from '../enums/usable-item-filter';
import { UsableItemScrollFilter } from '../enums/usable-item-scroll-filter';
import {
  resolveUsableItemFilter,
  resolveUsableItemScrollFilter,
} from '../utils/usable-item-filter-options';

import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

export const useUsableItemFilters = ({
  initial_filter: initialFilter,
  setFilters,
}: UseUsableItemFiltersParams): UseUsableItemFiltersDefinition => {
  const [activeFilter, setActiveFilter] = useState<UsableItemFilter | null>(
    resolveUsableItemFilter(initialFilter)
  );
  const [scrollFilter, setScrollFilter] = useState<UsableItemScrollFilter>(
    UsableItemScrollFilter.ALL
  );

  const selectFilter = (item: DropdownItem): void => {
    const filter = resolveUsableItemFilter(item.value);

    setActiveFilter(filter);

    if (filter === null) {
      return;
    }

    if (filter === UsableItemFilter.SCROLLS) {
      setScrollFilter(UsableItemScrollFilter.ALL);
    }

    setFilters({ [filter]: true });
  };

  const selectScrollFilter = (item: DropdownItem): void => {
    const filter = resolveUsableItemScrollFilter(item.value);

    if (filter === null) {
      return;
    }

    setScrollFilter(filter);
    setFilters({ [filter]: true });
  };

  const clearFilters = (): void => {
    setActiveFilter(null);
    setScrollFilter(UsableItemScrollFilter.ALL);
    setFilters({});
  };

  return {
    activeFilter,
    scrollFilter,
    selectFilter,
    selectScrollFilter,
    clearFilters,
  };
};
