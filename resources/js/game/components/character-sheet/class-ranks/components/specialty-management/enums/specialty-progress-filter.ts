export enum SpecialtyProgressFilter {
  ALL,
  MASTERED,
  IN_PROGRESS,
  AVAILABLE,
}

export const isSpecialtyProgressFilter = (
  value: string | number
): value is SpecialtyProgressFilter =>
  typeof value === 'number' &&
  Object.values(SpecialtyProgressFilter).some((filter) => filter === value);
