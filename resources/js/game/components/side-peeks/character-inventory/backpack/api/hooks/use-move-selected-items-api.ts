import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseMoveSelectedItemsApiDefinition from './definitions/use-move-selected-items-api-definition';
import UseMoveSelectedItemsApiParams from './definitions/use-move-selected-items-api-params';
import { CharacterInventoryApiUrls } from '../../../api/enums/character-inventory-api-urls';
import MoveSelectedItemsRequestDefinition from '../definitions/move-selected-items-request-definition';
import MoveSelectedItemsResponseDefinition from '../definitions/move-selected-items-response-definition';

export const useMoveSelectedItemsApi = ({
  character_id,
  on_success,
}: UseMoveSelectedItemsApiParams): UseMoveSelectedItemsApiDefinition => {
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

  const moveSelectedItems = useCallback(
    async (request: MoveSelectedItemsRequestDefinition): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          MoveSelectedItemsResponseDefinition,
          never,
          MoveSelectedItemsRequestDefinition
        >(
          getUrl(CharacterInventoryApiUrls.CHARACTER_MOVE_SELECTED, {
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
            'Unable to move the selected items to the set.'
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

  return { loading, error, moveSelectedItems };
};
