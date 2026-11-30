import { WhosPlayingPresenceStatus } from '../../enums/whos-playing-presence-status';

export const DOT_COLOR_CLASS_NAMES: Record<WhosPlayingPresenceStatus, string> =
  {
    [WhosPlayingPresenceStatus.ONLINE]: 'bg-emerald-500 dark:bg-emerald-400',
    [WhosPlayingPresenceStatus.IDLE]: 'bg-marigold-600 dark:bg-marigold-500',
  };

export const PLAYED_DOT_COLOR_CLASS_NAME = 'bg-gray-600 dark:bg-gray-500';
