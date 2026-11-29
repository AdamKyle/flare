import React, { ReactNode, useId } from 'react';

import WhosPlayingActivityChart from './whos-playing-activity-chart';
import WhosPlayingCardHeading from './whos-playing-card-heading';
import { buildWhosPlayingPeriodTabs } from '../utils/build-whos-playing-period-tabs';

import Card from 'ui/cards/card';
import { PillTabsOverflow } from 'ui/tabs/enums/pill-tabs-overflow';
import PillTabs from 'ui/tabs/pill-tabs';

const WHOS_PLAYING_ACTIVITY_TABS = buildWhosPlayingPeriodTabs(
  WhosPlayingActivityChart
);

const WhosPlayingActivity = (): ReactNode => {
  const headingId = useId();

  return (
    <Card>
      <section aria-labelledby={headingId}>
        <WhosPlayingCardHeading
          id={headingId}
          title="Logins and sign-ups"
          subtitle="Counted once per player per day"
        />

        <PillTabs
          tabs={WHOS_PLAYING_ACTIVITY_TABS}
          ariaLabel="Activity period"
          overflow={PillTabsOverflow.SCROLL}
        />
      </section>
    </Card>
  );
};

export default WhosPlayingActivity;
