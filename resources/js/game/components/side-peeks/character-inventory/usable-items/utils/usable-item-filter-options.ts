import { UsableItemFilter } from '../enums/usable-item-filter';
import { UsableItemScrollFilter } from '../enums/usable-item-scroll-filter';

import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

export const usableItemFilterOptions: DropdownItem[] = [
  { label: 'Increase Stats', value: UsableItemFilter.INCREASE_STATS },
  { label: 'Effects Skills', value: UsableItemFilter.EFFECTS_SKILLS },
  {
    label: 'Effects Base Modifiers',
    value: UsableItemFilter.EFFECTS_BASE_MODIFIERS,
  },
  { label: 'Damages Kingdoms', value: UsableItemFilter.DAMAGES_KINGDOMS },
  { label: 'Holy Oils', value: UsableItemFilter.HOLY_OILS },
  { label: 'Scrolls', value: UsableItemFilter.SCROLLS },
];

export const usableItemScrollFilterOptions: DropdownItem[] = [
  { label: 'All Scrolls', value: UsableItemScrollFilter.ALL },
  { label: 'XP Scrolls', value: UsableItemScrollFilter.XP },
  { label: 'Currency Scrolls', value: UsableItemScrollFilter.CURRENCY },
  { label: 'Item Scrolls', value: UsableItemScrollFilter.ITEM },
];

export const resolveUsableItemFilter = (
  value: DropdownItem['value'] | undefined
): UsableItemFilter | null =>
  Object.values(UsableItemFilter).find((filter) => filter === value) ?? null;

export const resolveUsableItemScrollFilter = (
  value: DropdownItem['value']
): UsableItemScrollFilter | null =>
  Object.values(UsableItemScrollFilter).find((filter) => filter === value) ??
  null;
