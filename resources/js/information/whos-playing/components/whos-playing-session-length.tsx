import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';
import { useFetchWhosPlayingSessionLength } from '../api/hooks/use-fetch-whos-playing-session-length';
import { formatChartDay } from '../utils/format-chart-day';

import { formatFloat } from 'game-utils/format-number';

import Card from 'ui/cards/card';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const WhosPlayingSessionLength = (): ReactNode => {
  const { data, loading, error } = useFetchWhosPlayingSessionLength(
    WhosPlayingPeriod.LAST_SEVEN_DAYS
  );

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error || !data) {
    return <ApiErrorAlert apiError="Unable to load the session length." />;
  }

  return (
    <Card>
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">
        Average session length
      </h2>

      <Dl>
        {data.labels.map((label, index) => (
          <React.Fragment key={label}>
            <Dt>{formatChartDay(Date.parse(label))}</Dt>
            <Dd>{formatFloat(data.data[index])} minutes</Dd>
          </React.Fragment>
        ))}
      </Dl>
    </Card>
  );
};

export default WhosPlayingSessionLength;
