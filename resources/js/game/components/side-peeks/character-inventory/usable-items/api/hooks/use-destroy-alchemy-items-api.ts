import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseDestroyAlchemyItemsApiDefinition from './definitions/use-destroy-alchemy-items-api-definition';
import UseDestroyAlchemyItemsApiParams from './definitions/use-destroy-alchemy-items-api-params';
import DestroyAlchemyItemRequestDefinition from '../definitions/destroy-alchemy-item-request-definition';
import DestroyAlchemyItemResponseDefinition from '../definitions/destroy-alchemy-item-response-definition';
import { UsableItemApiUrls } from '../enums/usable-item-api-urls';

export const useDestroyAlchemyItemsApi = ({
  character_id,
  on_success,
}: UseDestroyAlchemyItemsApiParams): UseDestroyAlchemyItemsApiDefinition => {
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

  const destroyAlchemyItems = useCallback(
    async (slotId: number | null): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      const isDestroyingAll = slotId === null;
      const url = isDestroyingAll
        ? UsableItemApiUrls.DESTROY_ALL_ALCHEMY_ITEMS
        : UsableItemApiUrls.DESTROY_ALCHEMY_ITEM;
      const request: DestroyAlchemyItemRequestDefinition = isDestroyingAll
        ? {}
        : { slot_id: slotId };

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          DestroyAlchemyItemResponseDefinition,
          never,
          DestroyAlchemyItemRequestDefinition
        >(getUrl(url, { character: character_id }), request, {
          signal: controller.signal,
        });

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
            'Unable to destroy the alchemy items.'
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

  return { loading, error, destroyAlchemyItems };
};
