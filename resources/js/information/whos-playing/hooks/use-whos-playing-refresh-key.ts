import { useContext } from 'react';

import { WhosPlayingRefreshContext } from '../context/whos-playing-refresh-context';

export const useWhosPlayingRefreshKey = (): number => {
  return useContext(WhosPlayingRefreshContext);
};
