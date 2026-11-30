import React, { ReactNode, useState } from 'react';

import WhosPlayingActivity from './whos-playing-activity';
import WhosPlayingCharacters from './whos-playing-characters';
import WhosPlayingSessionLength from './whos-playing-session-length';
import WhosPlayingSummary from './whos-playing-summary';
import { WhosPlayingRefreshContext } from '../context/whos-playing-refresh-context';
import { useWhosPlayingLiveRefresh } from '../websockets/hooks/use-whos-playing-live-refresh';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import ContainerWithTitle from 'ui/container/container-with-title';

const PAGE_TITLE = "Who's Playing Tlessa?";
const HOME_BUTTON_LABEL = 'Home';
const HOME_URL = '/';

const WhosPlayingPage = (): ReactNode => {
  const [refreshKey, setRefreshKey] = useState(0);

  const handleLiveRefresh = (): void => {
    setRefreshKey((previous) => previous + 1);
  };

  useWhosPlayingLiveRefresh(handleLiveRefresh);

  return (
    <WhosPlayingRefreshContext.Provider value={refreshKey}>
      <ContainerWithTitle
        title={PAGE_TITLE}
        action_href={HOME_URL}
        action_button_label={HOME_BUTTON_LABEL}
        action_button_variant={ButtonVariant.PRIMARY}
        is_page_title
      >
        <div className="mt-5 flex flex-col gap-5">
          <WhosPlayingSummary />

          <div className="flex flex-col gap-5 lg:grid lg:grid-cols-2">
            <WhosPlayingCharacters />

            <div className="flex min-w-0 flex-col gap-5">
              <WhosPlayingSessionLength />
              <WhosPlayingActivity />
            </div>
          </div>
        </div>
      </ContainerWithTitle>
    </WhosPlayingRefreshContext.Provider>
  );
};

export default WhosPlayingPage;
