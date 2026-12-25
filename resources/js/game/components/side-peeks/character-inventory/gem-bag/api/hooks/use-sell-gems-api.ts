import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseSellGemsApiDefinition from './definitions/use-sell-gems-api-definition';
import UseSellGemsApiParams from './definitions/use-sell-gems-api-params';
import SellGemsResponseDefinition from '../definitions/sell-gems-response-definition';
import { GemBagApiUrls } from '../enums/gem-bag-api-urls';

export const useSellGemsApi = ({
  character_id,
  on_success,
}: UseSellGemsApiParams): UseSellGemsApiDefinition => {
  const { apiHandler, getUrl } = useApiHandler();
  const { handleInactivity } = useActivityTimeout();

  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<AxiosErrorDefinition | null>(null);

  const abortControllerRef = useRef<AbortController | null>(null);

  useEffect(() => {
    return () => {
      const activeController = abortControllerRef.current;

      abortControllerRef.current = null;
      activeController?.abort();
    };
  }, []);

  const sellGems = useCallback(
    async (gemBagSlotId: number | null): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      const url =
        gemBagSlotId === null
          ? getUrl(GemBagApiUrls.SELL_ALL_GEMS, { character: character_id })
          : getUrl(GemBagApiUrls.SELL_GEM, {
              character: character_id,
              gemBagSlot: gemBagSlotId,
            });

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          SellGemsResponseDefinition,
          never,
          Record<string, never>
        >(url, {}, { signal: controller.signal });

        if (abortControllerRef.current !== controller) {
          return;
        }

        on_success(response.message);
      } catch (requestError) {
        if (axios.isCancel(requestError)) {
          return;
        }

        setError({
          message: resolveApiErrorMessage(
            requestError,
            'Unable to sell the gems.'
          ),
        });

        if (requestError instanceof AxiosError) {
          handleInactivity({ setError, response: requestError });
        }
      } finally {
        if (abortControllerRef.current === controller) {
          abortControllerRef.current = null;
          setLoading(false);
        }
      }
    },
    [apiHandler, getUrl, character_id, on_success, handleInactivity]
  );

  return { loading, error, sellGems };
};
