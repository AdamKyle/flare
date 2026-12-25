import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseSaveEquippedAsSetApiDefinition from './definitions/use-save-equipped-as-set-api-definition';
import UseSetActionApiParams from './definitions/use-set-action-api-params';
import { CharacterInventoryApiUrls } from '../../../api/enums/character-inventory-api-urls';
import SaveEquippedAsSetRequestDefinition from '../definitions/save-equipped-as-set-request-definition';
import SetActionResponseDefinition from '../definitions/set-action-response-definition';
import { resolveSetActionError } from '../utils/resolve-set-action-error';

export const useSaveEquippedAsSetApi = ({
  character_id,
  on_success,
}: UseSetActionApiParams): UseSaveEquippedAsSetApiDefinition => {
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

  const saveEquippedAsSet = useCallback(
    async (setId: number): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          SetActionResponseDefinition,
          never,
          SaveEquippedAsSetRequestDefinition
        >(
          getUrl(CharacterInventoryApiUrls.CHARACTER_SAVE_EQUIPPED_AS_SET, {
            character: character_id,
          }),
          { move_to_set: setId },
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

        setError(
          resolveSetActionError(
            requestError,
            'Unable to save your equipped gear to this set.'
          )
        );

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

  return { loading, error, saveEquippedAsSet };
};
