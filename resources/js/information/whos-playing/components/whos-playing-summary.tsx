import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import WhosPlayingCounts from './whos-playing-counts';
import WhosPlayingOnlineNow from './whos-playing-online-now';
import { useFetchWhosPlayingSummary } from '../api/hooks/use-fetch-whos-playing-summary';

import Card from 'ui/cards/card';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const WhosPlayingSummary = (): ReactNode => {
  const { data, loading, error } = useFetchWhosPlayingSummary();

  if (loading) {
    return <InfiniteLoader />;
  }

  if (!data) {
    return (
      <ApiErrorAlert
        apiError={error?.message ?? "Unable to load who's playing."}
      />
    );
  }

  return (
    <>
      {error && <ApiErrorAlert apiError={error.message} />}
      <Card>
        <div className="mb-4 md:w-56">
          <WhosPlayingOnlineNow online_now={data.online_now} />
        </div>

        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
          <WhosPlayingCounts title="Sign-ups" counts={data.signup_summary} />
          <WhosPlayingCounts title="Logins" counts={data.login_summary} />
        </div>
      </Card>
    </>
  );
};

export default WhosPlayingSummary;
