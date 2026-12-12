import React, { ReactNode } from 'react';

import WhosPlayingActivity from './whos-playing-activity';
import WhosPlayingCharacters from './whos-playing-characters';
import WhosPlayingSessionLength from './whos-playing-session-length';
import WhosPlayingSummary from './whos-playing-summary';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import ContainerWithTitle from 'ui/container/container-with-title';

const PAGE_TITLE = "Who's Playing Tlessa?";
const HOME_BUTTON_LABEL = 'Home';
const HOME_URL = '/';

const WhosPlayingPage = (): ReactNode => {
  return (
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
  );
};

export default WhosPlayingPage;
