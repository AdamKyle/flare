import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import { useFetchWhosPlayingSummary } from '../api/hooks/use-fetch-whos-playing-summary';

import { formatNumberWithCommas } from 'game-utils/format-number';

import Card from 'ui/cards/card';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const WhosPlayingSummary = (): ReactNode => {
  const { data, loading, error } = useFetchWhosPlayingSummary();

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error || !data) {
    return (
      <ApiErrorAlert
        apiError={error?.message ?? "Unable to load who's playing."}
      />
    );
  }

  return (
    <Card>
      <p className="text-center text-2xl text-gray-800 dark:text-gray-300">
        {formatNumberWithCommas(data.online_now)} online now
      </p>
    </Card>
  );
};

export default WhosPlayingSummary;
