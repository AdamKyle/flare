import { UsableItemFilter } from '../../enums/usable-item-filter';
import { UsableItemScrollFilter } from '../../enums/usable-item-scroll-filter';

import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

export default interface UseUsableItemFiltersDefinition {
  activeFilter: UsableItemFilter | null;
  scrollFilter: UsableItemScrollFilter;
  selectFilter: (item: DropdownItem) => void;
  selectScrollFilter: (item: DropdownItem) => void;
  clearFilters: () => void;
}
