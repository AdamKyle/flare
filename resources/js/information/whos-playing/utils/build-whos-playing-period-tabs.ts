import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';
import WhosPlayingPeriodTabProps from '../types/whos-playing-period-tab-props';

import { ComponentFromProps, TabTupleFromProps } from 'ui/tabs/types/tab-item';

export const buildWhosPlayingPeriodTabs = (
  component: ComponentFromProps<WhosPlayingPeriodTabProps>
): Readonly<
  TabTupleFromProps<
    [
      WhosPlayingPeriodTabProps,
      WhosPlayingPeriodTabProps,
      WhosPlayingPeriodTabProps,
    ]
  >
> =>
  [
    {
      label: 'Last 7 days',
      component,
      props: { period: WhosPlayingPeriod.LAST_SEVEN_DAYS },
    },
    {
      label: 'Last 14 days',
      component,
      props: { period: WhosPlayingPeriod.LAST_FOURTEEN_DAYS },
    },
    {
      label: 'Last month',
      component,
      props: { period: WhosPlayingPeriod.LAST_MONTH },
    },
  ] as const;
