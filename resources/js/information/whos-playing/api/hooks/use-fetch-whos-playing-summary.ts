import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseFetchWhosPlayingSummaryDefinition from './definitions/use-fetch-whos-playing-summary-definition';
import { useWhosPlayingRefreshKey } from '../../hooks/use-whos-playing-refresh-key';
import WhosPlayingSummaryDefinition from '../definitions/whos-playing-summary-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';

export const useFetchWhosPlayingSummary =
  (): UseFetchWhosPlayingSummaryDefinition => {
    const { apiHandler, getUrl } = useApiHandler();
    const refreshKey = useWhosPlayingRefreshKey();

    const [data, setData] = useState<WhosPlayingSummaryDefinition | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] =
      useState<UseFetchWhosPlayingSummaryDefinition['error']>(null);

    const requestGenerationRef = useRef(0);
    const abortControllerRef = useRef<AbortController | null>(null);

    const fetchResource = useCallback(async () => {
      requestGenerationRef.current += 1;
      const requestGeneration = requestGenerationRef.current;

      abortControllerRef.current?.abort();
      const controller = new AbortController();
      abortControllerRef.current = controller;

      setError(null);

      try {
        const result = await apiHandler.get<
          WhosPlayingSummaryDefinition,
          Record<string, never>
        >(getUrl(WhosPlayingApiUrls.SUMMARY), { signal: controller.signal });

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
            "Unable to load who's playing."
          ),
        });
      } finally {
        if (requestGenerationRef.current === requestGeneration) {
          setLoading(false);
        }
      }
    }, [apiHandler, getUrl]);

    useEffect(() => {
      void fetchResource();

      return () => {
        abortControllerRef.current?.abort();
      };
    }, [fetchResource, refreshKey]);

    return { data, loading, error };
  };
