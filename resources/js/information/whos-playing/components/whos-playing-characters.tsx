import React, { ReactNode, useId } from 'react';

import WhosPlayingCardHeading from './whos-playing-card-heading';
import WhosPlayingCharacterList from './whos-playing-character-list';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const WhosPlayingCharacters = (): ReactNode => {
  const headingId = useId();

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
      <section aria-labelledby={headingId}>
        <WhosPlayingCardHeading id={headingId} title="Who's online?" />

        <PillTabs tabs={tabs} ariaLabel="Who's online period" />
      </section>
    </Card>
  );
};

export default WhosPlayingCharacters;
