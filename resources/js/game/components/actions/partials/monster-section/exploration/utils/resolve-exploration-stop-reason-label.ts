import { ExplorationStopReason } from '../enums/exploration-stop-reason';

const EXPLORATION_STOP_REASON_LABELS: Record<string, string> = {
  [ExplorationStopReason.PLAYER_STOPPED]: 'Stopped by you',
  [ExplorationStopReason.NATURAL_END]: 'Finished',
  [ExplorationStopReason.MISSING_AUTOMATION]:
    'Exploration was no longer running',
  [ExplorationStopReason.FIGHT_FAILED]: 'A fight could not be completed',
  [ExplorationStopReason.FAILED]: 'Ended by an error',
  [ExplorationStopReason.CHARACTER_DIED]: 'You died',
  [ExplorationStopReason.MALFORMED_FIGHT_DATA]: 'A fight could not be read',
  [ExplorationStopReason.MAX_ATTEMPTS_REACHED]: 'Too many fights failed',
};

export const resolveExplorationStopReasonLabel = (reason: string): string =>
  EXPLORATION_STOP_REASON_LABELS[reason] ?? 'Ended';
