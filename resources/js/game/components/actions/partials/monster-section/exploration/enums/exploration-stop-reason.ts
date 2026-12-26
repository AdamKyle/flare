export enum ExplorationStopReason {
  PLAYER_STOPPED = 'player_stopped',
  NATURAL_END = 'natural_end',
  MISSING_AUTOMATION = 'missing_automation',
  FIGHT_FAILED = 'fight_failed',
  FAILED = 'failed',
  CHARACTER_DIED = 'character_died',
  MALFORMED_FIGHT_DATA = 'malformed_fight_data',
  MAX_ATTEMPTS_REACHED = 'max_attempts_reached',
}
