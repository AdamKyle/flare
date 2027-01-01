import { AttackType } from '../enums/attack-type';

const ATTACK_TYPE_LABELS: Record<AttackType, string> = {
  [AttackType.ATTACK]: 'Attack',
  [AttackType.CAST]: 'Cast',
  [AttackType.ATTACK_AND_CAST]: 'Atk & Cast',
  [AttackType.CAST_AND_ATTACK]: 'Cast & Atk',
  [AttackType.DEFEND]: 'Defend',
};

export const resolveAttackTypeLabel = (attackType: AttackType): string =>
  ATTACK_TYPE_LABELS[attackType];
