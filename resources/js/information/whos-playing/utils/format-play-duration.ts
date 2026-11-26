const formatTimeUnit = (
  amount: number,
  singular: string,
  plural: string
): string => {
  return `${amount} ${amount === 1 ? singular : plural}`;
};

export const formatPlayDuration = (seconds: number): string => {
  const safeSeconds = Math.max(0, Math.floor(seconds));
  const hours = Math.floor(safeSeconds / 3600);
  const minutes = Math.floor((safeSeconds % 3600) / 60);

  if (hours === 0 && minutes === 0) {
    return 'less than a minute';
  }

  if (hours === 0) {
    return formatTimeUnit(minutes, 'minute', 'minutes');
  }

  if (minutes === 0) {
    return formatTimeUnit(hours, 'hour', 'hours');
  }

  return `${formatTimeUnit(hours, 'hour', 'hours')} ${formatTimeUnit(
    minutes,
    'minute',
    'minutes'
  )}`;
};
