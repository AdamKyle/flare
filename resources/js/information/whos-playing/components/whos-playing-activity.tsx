import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import { WhosPlayingPeriod } from '../api/enums/whos-playing-period';
import { useFetchWhosPlayingActivity } from '../api/hooks/use-fetch-whos-playing-activity';
import { formatChartDay } from '../utils/format-chart-day';

import { formatNumberWithCommas } from 'game-utils/format-number';

import Card from 'ui/cards/card';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const WhosPlayingActivity = (): ReactNode => {
  const { data, loading, error } = useFetchWhosPlayingActivity(
    WhosPlayingPeriod.LAST_SEVEN_DAYS
  );

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error) {
    return <ApiErrorAlert apiError={error.message} />;
  }

  if (!data) {
    return null;
  }

  return (
    <Card>
      <h2 className="mb-2 text-lg text-gray-800 dark:text-gray-300">
        Logins and sign-ups
      </h2>

      <Dl>
        {data.labels.map((label, index) => (
          <React.Fragment key={label}>
            <Dt>{formatChartDay(Date.parse(label))}</Dt>
            <Dd>
              Logins: {formatNumberWithCommas(data.logins[index])}, Sign-ups:{' '}
              {formatNumberWithCommas(data.sign_ups[index])}
            </Dd>
          </React.Fragment>
        ))}
      </Dl>
    </Card>
  );
};

export default WhosPlayingActivity;
