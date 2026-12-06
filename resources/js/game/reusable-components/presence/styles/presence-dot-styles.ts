import { PresenceStatus } from '../enums/presence-status';

export const DOT_COLOR_CLASS_NAMES: Record<PresenceStatus, string> = {
  [PresenceStatus.ONLINE]: 'bg-emerald-500 dark:bg-emerald-400',
  [PresenceStatus.IDLE]: 'bg-marigold-600 dark:bg-marigold-500',
};

export const LIGHT_SURFACE_DOT_COLOR_CLASS_NAMES: Record<
  PresenceStatus,
  string
> = {
  [PresenceStatus.ONLINE]: 'bg-emerald-600 dark:bg-emerald-600',
  [PresenceStatus.IDLE]: 'bg-marigold-600 dark:bg-marigold-600',
};
