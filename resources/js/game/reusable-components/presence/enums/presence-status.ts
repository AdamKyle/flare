export enum PresenceStatus {
  ONLINE = 'online',
  IDLE = 'idle',
}

export const PRESENCE_LABELS: Record<PresenceStatus, string> = {
  [PresenceStatus.ONLINE]: 'Online',
  [PresenceStatus.IDLE]: 'Idle',
};
