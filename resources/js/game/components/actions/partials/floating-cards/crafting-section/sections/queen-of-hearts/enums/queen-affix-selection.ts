export enum QueenAffixSelection {
  PREFIX = 'prefix',
  SUFFIX = 'suffix',
  ALL_ENCHANTMENTS = 'all-enchantments',
}

export const isQueenAffixSelection = (
  value: string | number
): value is QueenAffixSelection =>
  Object.values(QueenAffixSelection).some((selection) => selection === value);
