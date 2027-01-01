import { useEffect, useState } from 'react';

const matchesMinWidth = (minWidthPx: number): boolean =>
  window.matchMedia(`(min-width: ${minWidthPx}px)`).matches;

export const useMinWidthMediaQuery = (minWidthPx: number): boolean => {
  const [isMatch, setIsMatch] = useState<boolean>(() =>
    matchesMinWidth(minWidthPx)
  );

  useEffect(() => {
    const mediaQuery = window.matchMedia(`(min-width: ${minWidthPx}px)`);

    const handleChange = (event: MediaQueryListEvent): void => {
      setIsMatch(event.matches);
    };

    setIsMatch(mediaQuery.matches);
    mediaQuery.addEventListener('change', handleChange);

    return () => {
      mediaQuery.removeEventListener('change', handleChange);
    };
  }, [minWidthPx]);

  return isMatch;
};
