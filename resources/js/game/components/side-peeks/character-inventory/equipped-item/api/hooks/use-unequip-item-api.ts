import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseUnequipItemApiDefinition from './definitions/use-unequip-item-api-definition';
import UseUnequipItemApiParams from './definitions/use-unequip-item-api-params';
import { CharacterInventoryApiUrls } from '../../../api/enums/character-inventory-api-urls';
import UnequipItemRequestDefinition from '../definitions/unequip-item-request-definition';
import UnequipItemResponseDefinition from '../definitions/unequip-item-response-definition';

export const useUnequipItemApi = ({
  character_id,
  on_success,
}: UseUnequipItemApiParams): UseUnequipItemApiDefinition => {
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

  const unequipItem = useCallback(
    async (request: UnequipItemRequestDefinition): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          UnequipItemResponseDefinition,
          never,
          UnequipItemRequestDefinition
        >(
          getUrl(CharacterInventoryApiUrls.CHARACTER_UNEQUIP, {
            character: character_id,
          }),
          request,
          { signal: controller.signal }
        );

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
            'Unable to unequip the item.'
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

  return { loading, error, unequipItem };
};
