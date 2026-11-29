import React, { ReactNode, useId } from 'react';

import WhosPlayingActivityChart from './whos-playing-activity-chart';
import WhosPlayingCardHeading from './whos-playing-card-heading';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const WhosPlayingActivity = (): ReactNode => {
  const headingId = useId();

  const tabs = [
    {
      label: 'Last 7 days',
      component: WhosPlayingActivityChart,
      props: { period: WhosPlayingPeriod.LAST_SEVEN_DAYS },
    },
    {
      label: 'Last 14 days',
      component: WhosPlayingActivityChart,
      props: { period: WhosPlayingPeriod.LAST_FOURTEEN_DAYS },
    },
    {
      label: 'Last month',
      component: WhosPlayingActivityChart,
      props: { period: WhosPlayingPeriod.LAST_MONTH },
    },
  ] as const;

  return (
    <Card>
      <section aria-labelledby={headingId}>
        <WhosPlayingCardHeading
          id={headingId}
          title="Logins and sign-ups"
          subtitle="Counted once per player per day"
        />

        <PillTabs tabs={tabs} ariaLabel="Activity period" />
      </section>
    </Card>
  );
};

export default WhosPlayingActivity;
