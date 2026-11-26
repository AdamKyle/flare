import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseFetchWhosPlayingActivityDefinition from './definitions/use-fetch-whos-playing-activity-definition';
import { useWhosPlayingRefreshKey } from '../../hooks/use-whos-playing-refresh-key';
import WhosPlayingActivityDefinition from '../definitions/whos-playing-activity-definition';
import WhosPlayingActivityRequestDefinition from '../definitions/whos-playing-activity-request-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';
import { WhosPlayingPeriod } from '../enums/whos-playing-period';

export const useFetchWhosPlayingActivity = (
  period: WhosPlayingPeriod
): UseFetchWhosPlayingActivityDefinition => {
  const { apiHandler, getUrl } = useApiHandler();
  const refreshKey = useWhosPlayingRefreshKey();

  const [data, setData] =
    useState<UseFetchWhosPlayingActivityDefinition['data']>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] =
    useState<UseFetchWhosPlayingActivityDefinition['error']>(null);

  const requestGenerationRef = useRef(0);
  const abortControllerRef = useRef<AbortController | null>(null);

  const fetchActivity = useCallback(async () => {
    requestGenerationRef.current += 1;
    const requestGeneration = requestGenerationRef.current;

    abortControllerRef.current?.abort();
    const controller = new AbortController();
    abortControllerRef.current = controller;

    setError(null);

    try {
      const result = await apiHandler.get<
        WhosPlayingActivityDefinition,
        WhosPlayingActivityRequestDefinition
      >(getUrl(WhosPlayingApiUrls.ACTIVITY), {
        signal: controller.signal,
        params: { period },
      });

      if (requestGenerationRef.current !== requestGeneration) {
        return;
      }

      setData(result);
    } catch (errorInstance) {
      if (axios.isCancel(errorInstance)) {
        return;
      }

      if (requestGenerationRef.current !== requestGeneration) {
        return;
      }

      setError({
        message: resolveApiErrorMessage(
          errorInstance,
          'Unable to load the activity.'
        ),
      });
    } finally {
      if (requestGenerationRef.current === requestGeneration) {
        setLoading(false);
      }
    }
  }, [apiHandler, getUrl, period]);

  useEffect(() => {
    void fetchActivity();

    return () => {
      abortControllerRef.current?.abort();
    };
  }, [fetchActivity, refreshKey]);

  return { data, loading, error };
};
