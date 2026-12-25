export enum ClassRankProgressFilter {
  ALL,
  MASTERED,
  HAS_PROGRESS,
  NOT_MASTERED,
}

export const isClassRankProgressFilter = (
  value: string | number
): value is ClassRankProgressFilter =>
  typeof value === 'number' &&
  Object.values(ClassRankProgressFilter).some((filter) => filter === value);
