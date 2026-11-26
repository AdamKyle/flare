import React, { ReactNode } from 'react';

import WhosPlayingCharacterList from './whos-playing-character-list';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const WhosPlayingCharacters = (): ReactNode => {
  const tabs = [
    {
      label: 'Online now',
      component: WhosPlayingCharacterList,
      props: { period: WhosPlayingPeriod.NOW },
    },
    {
      label: 'Last 7 days',
      component: WhosPlayingCharacterList,
      props: { period: WhosPlayingPeriod.LAST_SEVEN_DAYS },
    },
    {
      label: 'Last 14 days',
      component: WhosPlayingCharacterList,
      props: { period: WhosPlayingPeriod.LAST_FOURTEEN_DAYS },
    },
    {
      label: 'Last month',
      component: WhosPlayingCharacterList,
      props: { period: WhosPlayingPeriod.LAST_MONTH },
    },
  ] as const;

  return (
    <Card>
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">
        Characters
      </h2>

      <PillTabs tabs={tabs} ariaLabel="Characters" />
    </Card>
  );
};

export default WhosPlayingCharacters;
