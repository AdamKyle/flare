import WhosPlayingActivityDefinition from '../api/definitions/whos-playing-activity-definition';
import WhosPlayingActivityPointDefinition from '../types/whos-playing-activity-point-definition';

export const buildActivityPoints = (
  chart: WhosPlayingActivityDefinition
): WhosPlayingActivityPointDefinition[] =>
  chart.labels.map((label, index) => ({
    day: Date.parse(label),
    logins: chart.logins[index],
    sign_ups: chart.sign_ups[index],
  }));
