import React, { ReactNode, useState } from 'react';

import WhosPlayingActivity from './whos-playing-activity';
import WhosPlayingCharacters from './whos-playing-characters';
import WhosPlayingSessionLength from './whos-playing-session-length';
import WhosPlayingSummary from './whos-playing-summary';
import { WhosPlayingRefreshContext } from '../context/whos-playing-refresh-context';
import { useWhosPlayingLiveRefresh } from '../websockets/hooks/use-whos-playing-live-refresh';

const WhosPlayingPage = (): ReactNode => {
  const [refreshKey, setRefreshKey] = useState(0);

  const refresh = (): void => {
    setRefreshKey((previous) => previous + 1);
  };

  useWhosPlayingLiveRefresh(refresh);

  return (
    <WhosPlayingRefreshContext.Provider value={refreshKey}>
      <div className="flex flex-col gap-6">
        <WhosPlayingSummary />
        <WhosPlayingCharacters />
        <WhosPlayingSessionLength />
        <WhosPlayingActivity />
      </div>
    </WhosPlayingRefreshContext.Provider>
  );
};

export default WhosPlayingPage;
