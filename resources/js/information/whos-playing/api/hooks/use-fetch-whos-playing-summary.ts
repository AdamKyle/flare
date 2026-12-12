import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useEffect, useState } from 'react';

import UseFetchWhosPlayingSummaryDefinition from './definitions/use-fetch-whos-playing-summary-definition';
import WhosPlayingSummaryDefinition from '../definitions/whos-playing-summary-definition';
import { WhosPlayingApiUrls } from '../enums/whos-playing-api-urls';
import { WhosPlayingErrorMessages } from '../enums/whos-playing-error-messages';

export const useFetchWhosPlayingSummary =
  (): UseFetchWhosPlayingSummaryDefinition => {
    const { apiHandler, getUrl } = useApiHandler();

    const [data, setData] = useState<WhosPlayingSummaryDefinition | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] =
      useState<UseFetchWhosPlayingSummaryDefinition['error']>(null);

    useEffect(() => {
      const controller = new AbortController();

      const fetchSummary = async (): Promise<void> => {
        try {
          const result = await apiHandler.get<
            WhosPlayingSummaryDefinition,
            Record<string, never>
          >(getUrl(WhosPlayingApiUrls.SUMMARY), { signal: controller.signal });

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
              WhosPlayingErrorMessages.SUMMARY
            ),
          });
        } finally {
          if (!controller.signal.aborted) {
            setLoading(false);
          }
        }
      };

      void fetchSummary();

      return () => {
        controller.abort();
      };
    }, [apiHandler, getUrl]);

    return { data, loading, error };
  };
