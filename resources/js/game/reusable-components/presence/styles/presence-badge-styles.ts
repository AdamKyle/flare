import { PresenceStatus } from '../enums/presence-status';

export const BADGE_COLOR_CLASS_NAMES: Record<PresenceStatus, string> = {
  [PresenceStatus.ONLINE]: 'text-emerald-700 dark:text-emerald-400',
  [PresenceStatus.IDLE]: 'text-marigold-700 dark:text-marigold-500',
};

export const LIGHT_SURFACE_BADGE_COLOR_CLASS_NAMES: Record<
  PresenceStatus,
  string
> = {
  [PresenceStatus.ONLINE]: 'text-emerald-700 dark:text-emerald-700',
  [PresenceStatus.IDLE]: 'text-marigold-700 dark:text-marigold-700',
};
