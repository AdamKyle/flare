import { useEffect, useState } from 'react';

const CLOCK_TICK_MS = 60 * 1000;

export const useCurrentTime = (): number => {
  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    const interval = setInterval(() => setNow(Date.now()), CLOCK_TICK_MS);

    return () => {
      clearInterval(interval);
    };
  }, []);

  return now;
};
