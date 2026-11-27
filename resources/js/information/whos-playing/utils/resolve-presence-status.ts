import { WhosPlayingPresenceStatus } from '../enums/whos-playing-presence-status';

const IDLE_AFTER_MS = 30 * 60 * 1000;

export const resolvePresenceStatus = (
  lastActivity: string,
  now: number
): WhosPlayingPresenceStatus => {
  if (now - Date.parse(lastActivity) > IDLE_AFTER_MS) {
    return WhosPlayingPresenceStatus.IDLE;
  }

  return WhosPlayingPresenceStatus.ONLINE;
};
