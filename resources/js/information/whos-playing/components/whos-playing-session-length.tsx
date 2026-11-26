import React, { ReactNode } from 'react';

import WhosPlayingSessionLengthChart from './whos-playing-session-length-chart';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const WhosPlayingSessionLength = (): ReactNode => {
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
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">
        Average session length
      </h2>

      <PillTabs tabs={tabs} ariaLabel="Average session length" />
    </Card>
  );
};

export default WhosPlayingSessionLength;
