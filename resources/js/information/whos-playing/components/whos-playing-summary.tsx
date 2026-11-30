import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useId } from 'react';

import WhosPlayingCardHeading from './whos-playing-card-heading';
import WhosPlayingLiveChip from './whos-playing-live-chip';
import WhosPlayingOnlineNow from './whos-playing-online-now';
import WhosPlayingTotalsTable from './whos-playing-totals-table';
import { useFetchWhosPlayingSummary } from '../api/hooks/use-fetch-whos-playing-summary';
import { buildWhosPlayingTotalsRows } from '../utils/build-whos-playing-totals-rows';

import Card from 'ui/cards/card';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const UNABLE_TO_LOAD_SUMMARY_MESSAGE = "Unable to load who's playing.";
const WHOS_PLAYING_INTRO =
  'Sometimes we might be slow, sometimes we might be busy, who ever could be online?';

const WhosPlayingSummary = (): ReactNode => {
  const headingId = useId();
  const { data, loading, error } = useFetchWhosPlayingSummary();

  const loadErrorMessage = error?.message ?? UNABLE_TO_LOAD_SUMMARY_MESSAGE;

  if (loading) {
    return <InfiniteLoader />;
  }

  if (!data) {
    return <ApiErrorAlert apiError={loadErrorMessage} />;
  }

  const totalsRows = buildWhosPlayingTotalsRows(
    data.login_summary,
    data.signup_summary
  );

  return (
    <>
      {error && <ApiErrorAlert apiError={error.message} />}
      <Card>
        <section aria-labelledby={headingId}>
          <WhosPlayingCardHeading
            id={headingId}
            title="At a glance"
            accessory={<WhosPlayingLiveChip />}
          />

          <p className="mb-3.5 text-gray-700 italic dark:text-gray-400">
            {WHOS_PLAYING_INTRO}
          </p>

          <div className="flex flex-col gap-5 md:flex-row">
            <div className="md:grid md:w-56 md:shrink-0">
              <WhosPlayingOnlineNow online_now={data.online_now} />
            </div>

            <div className="min-w-0 flex-1">
              <WhosPlayingTotalsTable rows={totalsRows} />
            </div>
          </div>
        </section>
      </Card>
    </>
  );
};

export default WhosPlayingSummary;
