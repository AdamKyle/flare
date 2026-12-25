export enum QueenRerollType {
  BASE = 'base',
  STATS = 'stats',
  SKILLS = 'skills',
  DAMAGE = 'damage',
  RESISTANCE = 'resistance',
  EVERYTHING = 'everything',
}

export const isQueenRerollType = (
  value: string | number
): value is QueenRerollType =>
  Object.values(QueenRerollType).some((rerollType) => rerollType === value);
