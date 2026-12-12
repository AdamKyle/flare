import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useEffect, useState } from 'react';

import UseFetchWhosPlayingActivityDefinition from './definitions/use-fetch-whos-playing-activity-definition';
import WhosPlayingActivityDefinition from '../definitions/whos-playing-activity-definition';
import WhosPlayingActivityRequestDefinition from '../definitions/whos-playing-activity-request-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';
import { WhosPlayingErrorMessages } from '../enums/whos-playing-error-messages';
import { WhosPlayingPeriod } from '../enums/whos-playing-period';

export const useFetchWhosPlayingActivity = (
  period: WhosPlayingPeriod
): UseFetchWhosPlayingActivityDefinition => {
  const { apiHandler, getUrl } = useApiHandler();

  const [data, setData] =
    useState<UseFetchWhosPlayingActivityDefinition['data']>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] =
    useState<UseFetchWhosPlayingActivityDefinition['error']>(null);

  useEffect(() => {
    const controller = new AbortController();

    const fetchActivity = async (): Promise<void> => {
      try {
        const result = await apiHandler.get<
          WhosPlayingActivityDefinition,
          WhosPlayingActivityRequestDefinition
        >(getUrl(WhosPlayingApiUrls.ACTIVITY), {
          signal: controller.signal,
          params: { period },
        });

        if (controller.signal.aborted) {
          return;
        }

        setData(result);
      } catch (errorInstance) {
        if (axios.isCancel(errorInstance)) {
          return;
        }

        setError({
          message: resolveApiErrorMessage(
            errorInstance,
            WhosPlayingErrorMessages.ACTIVITY
          ),
        });
      } finally {
        if (!controller.signal.aborted) {
          setLoading(false);
        }
      }
    };

    void fetchActivity();

    return () => {
      controller.abort();
    };
  }, [apiHandler, getUrl, period]);

  return { data, loading, error };
};
