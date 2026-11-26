import React, { ReactNode } from 'react';

import WhosPlayingActivityChart from './whos-playing-activity-chart';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const WhosPlayingActivity = (): ReactNode => {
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
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">
        Logins and sign-ups
      </h2>

      <PillTabs tabs={tabs} ariaLabel="Logins and sign-ups" />
    </Card>
  );
};

export default WhosPlayingActivity;
