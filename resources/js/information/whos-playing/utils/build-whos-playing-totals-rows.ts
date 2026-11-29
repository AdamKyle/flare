import WhosPlayingCountsDefinition from '../api/definitions/whos-playing-counts-definition';
import WhosPlayingTotalsRowDefinition from '../types/whos-playing-totals-row-definition';

export const buildWhosPlayingTotalsRows = (
  logins: WhosPlayingCountsDefinition,
  signUps: WhosPlayingCountsDefinition
): WhosPlayingTotalsRowDefinition[] => [
  { label: 'Logins', ...logins },
  { label: 'Sign-ups', ...signUps },
];
