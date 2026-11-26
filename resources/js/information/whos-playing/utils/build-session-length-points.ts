import WhosPlayingSessionLengthDefinition from '../api/definitions/whos-playing-session-length-definition';
import WhosPlayingSessionLengthPointDefinition from '../types/whos-playing-session-length-point-definition';

export const buildSessionLengthPoints = (
  chart: WhosPlayingSessionLengthDefinition
): WhosPlayingSessionLengthPointDefinition[] =>
  chart.labels.map((label, index) => ({
    day: Date.parse(label),
    minutes: chart.data[index],
  }));
