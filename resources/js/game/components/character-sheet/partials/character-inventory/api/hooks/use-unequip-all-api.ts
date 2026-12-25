import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseUnequipAllApiDefinition from './definitions/use-unequip-all-api-definition';
import UseUnequipAllApiParams from './definitions/use-unequip-all-api-params';
import UnequipAllRequestDefinition from '../definitions/unequip-all-request-definition';
import UnequipAllResponseDefinition from '../definitions/unequip-all-response-definition';
import { CharacterEquippedApiUrls } from '../enums/character-equipped-api-urls';

export const useUnequipAllApi = ({
  character_id,
  on_success,
}: UseUnequipAllApiParams): UseUnequipAllApiDefinition => {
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

  const unequipAll = useCallback(
    async (isSetEquipped: boolean): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          UnequipAllResponseDefinition,
          never,
          UnequipAllRequestDefinition
        >(
          getUrl(CharacterEquippedApiUrls.CHARACTER_UNEQUIP_ALL, {
            character: character_id,
          }),
          { is_set_equipped: isSetEquipped },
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
            'Unable to unequip your gear.'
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

  return { loading, error, unequipAll };
};
