import { ExplorationStopReason } from '../enums/exploration-stop-reason';

const EXPLORATION_STOP_REASON_LABELS: Record<ExplorationStopReason, string> = {
  [ExplorationStopReason.PLAYER_STOPPED]: 'Stopped by you',
  [ExplorationStopReason.NATURAL_END]: 'Finished',
  [ExplorationStopReason.MISSING_AUTOMATION]:
    'Exploration was no longer running',
  [ExplorationStopReason.FIGHT_FAILED]: 'A fight could not be completed',
  [ExplorationStopReason.FAILED]: 'Ended by an error',
  [ExplorationStopReason.CHARACTER_DIED]: 'You died',
  [ExplorationStopReason.MALFORMED_FIGHT_DATA]: 'A fight could not be read',
  [ExplorationStopReason.MAX_ATTEMPTS_REACHED]: 'Too many fights failed',
  [ExplorationStopReason.UNEXPECTED_EXCEPTION]: 'Ended by an error',
  [ExplorationStopReason.QUEUE_JOB_FAILED]: 'Ended by an error',
};

const isExplorationStopReason = (
  reason: string
): reason is ExplorationStopReason =>
  Object.values<string>(ExplorationStopReason).includes(reason);

export const resolveExplorationStopReasonLabel = (reason: string): string => {
  if (!isExplorationStopReason(reason)) {
    return 'Ended';
  }

  return EXPLORATION_STOP_REASON_LABELS[reason];
};
