import { PresenceStatus } from '../enums/presence-status';

export const resolvePresenceStatus = (isIdle?: boolean): PresenceStatus =>
  isIdle ? PresenceStatus.IDLE : PresenceStatus.ONLINE;
