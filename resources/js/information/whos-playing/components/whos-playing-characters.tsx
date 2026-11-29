import React, { ReactNode, useId } from 'react';

import WhosPlayingCardHeading from './whos-playing-card-heading';
import WhosPlayingCharacterList from './whos-playing-character-list';
import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';

import Card from 'ui/cards/card';
import PillTabs from 'ui/tabs/pill-tabs';

const STRETCHED_COLUMN_CSS = 'lg:flex lg:min-h-0 lg:flex-1 lg:flex-col';

const WHOS_PLAYING_CHARACTER_TABS = [
  {
    label: 'Right now',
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

const WhosPlayingCharacters = (): ReactNode => {
  const headingId = useId();

  return (
    <Card
      additional_css="lg:flex lg:flex-col"
      additional_inner_css="lg:flex lg:flex-1 lg:flex-col"
    >
      <section
        aria-labelledby={headingId}
        className="lg:flex lg:flex-1 lg:flex-col"
      >
        <WhosPlayingCardHeading id={headingId} title="Who's online?" />

        <PillTabs
          tabs={WHOS_PLAYING_CHARACTER_TABS}
          ariaLabel="Who's online period"
          additional_css="lg:min-h-0 lg:flex-1"
          additional_panels_css={STRETCHED_COLUMN_CSS}
          additional_panel_css={STRETCHED_COLUMN_CSS}
        />
      </section>
    </Card>
  );
};

export default WhosPlayingCharacters;
