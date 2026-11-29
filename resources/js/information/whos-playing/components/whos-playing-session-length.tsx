import React, { ReactNode, useId } from 'react';

import WhosPlayingCardHeading from './whos-playing-card-heading';
import WhosPlayingSessionLengthChart from './whos-playing-session-length-chart';
import { buildWhosPlayingPeriodTabs } from '../utils/build-whos-playing-period-tabs';

import Card from 'ui/cards/card';
import { PillTabsOverflow } from 'ui/tabs/enums/pill-tabs-overflow';
import PillTabs from 'ui/tabs/pill-tabs';

const WHOS_PLAYING_SESSION_LENGTH_TABS = buildWhosPlayingPeriodTabs(
  WhosPlayingSessionLengthChart
);

const WhosPlayingSessionLength = (): ReactNode => {
  const headingId = useId();

  return (
    <Card>
      <section aria-labelledby={headingId}>
        <WhosPlayingCardHeading
          id={headingId}
          title="Average session length"
          subtitle="Minutes per completed session"
        />

        <PillTabs
          tabs={WHOS_PLAYING_SESSION_LENGTH_TABS}
          ariaLabel="Session length period"
          overflow={PillTabsOverflow.SCROLL}
        />
      </section>
    </Card>
  );
};

export default WhosPlayingSessionLength;
