const MILLISECONDS_PER_SECOND = 1000;
const SECONDS_PER_MINUTE = 60;
const MINUTES_PER_HOUR = 60;
const HOURS_PER_DAY = 24;

export const formatActiveAgo = (lastActivity: string, now: number): string => {
  const elapsedSeconds = Math.max(
    0,
    Math.floor((now - Date.parse(lastActivity)) / MILLISECONDS_PER_SECOND)
  );
  const minutes = Math.floor(elapsedSeconds / SECONDS_PER_MINUTE);

  if (minutes < 1) {
    return 'just now';
  }

  if (minutes < MINUTES_PER_HOUR) {
    return `${minutes} min ago`;
  }

  const hours = Math.floor(minutes / MINUTES_PER_HOUR);

  if (hours === 1) {
    return '1 hour ago';
  }

  if (hours < HOURS_PER_DAY) {
    return `${hours} hours ago`;
  }

  const days = Math.floor(hours / HOURS_PER_DAY);

  if (days === 1) {
    return '1 day ago';
  }

  return `${days} days ago`;
};
