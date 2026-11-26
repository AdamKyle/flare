import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseFetchWhosPlayingSessionLengthDefinition from './definitions/use-fetch-whos-playing-session-length-definition';
import WhosPlayingSessionLengthDefinition from '../definitions/whos-playing-session-length-definition';
import WhosPlayingSessionLengthRequestDefinition from '../definitions/whos-playing-session-length-request-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';
import { WhosPlayingPeriod } from '../enums/whos-playing-period';

export const useFetchWhosPlayingSessionLength = (
  period: WhosPlayingPeriod
): UseFetchWhosPlayingSessionLengthDefinition => {
  const { apiHandler, getUrl } = useApiHandler();

  const [data, setData] =
    useState<UseFetchWhosPlayingSessionLengthDefinition['data']>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] =
    useState<UseFetchWhosPlayingSessionLengthDefinition['error']>(null);

  const requestGenerationRef = useRef(0);
  const abortControllerRef = useRef<AbortController | null>(null);

  const fetchSessionLength = useCallback(async () => {
    requestGenerationRef.current += 1;
    const requestGeneration = requestGenerationRef.current;

    abortControllerRef.current?.abort();
    const controller = new AbortController();
    abortControllerRef.current = controller;

    setLoading(true);
    setError(null);

    try {
      const result = await apiHandler.get<
        WhosPlayingSessionLengthDefinition,
        WhosPlayingSessionLengthRequestDefinition
      >(getUrl(WhosPlayingApiUrls.SESSION_LENGTH), {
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
          'Unable to load the session length.'
        ),
      });
    } finally {
      if (requestGenerationRef.current === requestGeneration) {
        setLoading(false);
      }
    }
  }, [apiHandler, getUrl, period]);

  useEffect(() => {
    void fetchSessionLength();

    return () => {
      abortControllerRef.current?.abort();
    };
  }, [fetchSessionLength]);

  return { data, loading, error };
};
