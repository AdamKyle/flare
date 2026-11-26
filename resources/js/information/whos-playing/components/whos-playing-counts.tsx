import React, { ReactNode } from 'react';

import WhosPlayingCountsProps from './types/whos-playing-counts-props';

import { formatNumberWithCommas } from 'game-utils/format-number';

import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';

const WhosPlayingCounts = ({
  title,
  counts,
}: WhosPlayingCountsProps): ReactNode => {
  return (
    <section>
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">{title}</h2>

      <Dl>
        <Dt>Today</Dt>
        <Dd>{formatNumberWithCommas(counts.today)}</Dd>
        <Dt>Last hour</Dt>
        <Dd>{formatNumberWithCommas(counts.last_hour)}</Dd>
        <Dt>Last month</Dt>
        <Dd>{formatNumberWithCommas(counts.last_month)}</Dd>
        <Dt>Last year</Dt>
        <Dd>{formatNumberWithCommas(counts.last_year)}</Dd>
      </Dl>
    </section>
  );
};

export default WhosPlayingCounts;
