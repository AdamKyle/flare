import React, { ReactNode, useId } from 'react';

import WhosPlayingCardHeading from './whos-playing-card-heading';
import WhosPlayingSessionLengthChart from './whos-playing-session-length-chart';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const WhosPlayingSessionLength = (): ReactNode => {
  const headingId = useId();

  const tabs = [
    {
      label: 'Last 7 days',
      component: WhosPlayingSessionLengthChart,
      props: { period: WhosPlayingPeriod.LAST_SEVEN_DAYS },
    },
    {
      label: 'Last 14 days',
      component: WhosPlayingSessionLengthChart,
      props: { period: WhosPlayingPeriod.LAST_FOURTEEN_DAYS },
    },
    {
      label: 'Last month',
      component: WhosPlayingSessionLengthChart,
      props: { period: WhosPlayingPeriod.LAST_MONTH },
    },
  ] as const;

  return (
    <Card>
      <section aria-labelledby={headingId}>
        <WhosPlayingCardHeading
          id={headingId}
          title="Average session length"
          subtitle="Minutes per completed session"
        />

        <PillTabs tabs={tabs} ariaLabel="Session length period" />
      </section>
    </Card>
  );
};

export default WhosPlayingSessionLength;
