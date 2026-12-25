import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseRenameSetApiDefinition from './definitions/use-rename-set-api-definition';
import UseSetActionApiParams from './definitions/use-set-action-api-params';
import { CharacterInventoryApiUrls } from '../../../api/enums/character-inventory-api-urls';
import RenameSetRequestDefinition from '../definitions/rename-set-request-definition';
import SetActionResponseDefinition from '../definitions/set-action-response-definition';
import { resolveSetActionError } from '../utils/resolve-set-action-error';

export const useRenameSetApi = ({
  character_id,
  on_success,
}: UseSetActionApiParams): UseRenameSetApiDefinition => {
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

  const renameSet = useCallback(
    async (request: RenameSetRequestDefinition): Promise<void> => {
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
          RenameSetRequestDefinition
        >(
          getUrl(CharacterInventoryApiUrls.CHARACTER_RENAME_SET, {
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

        setError(
          resolveSetActionError(requestError, 'Unable to rename the set.')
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

  return { loading, error, renameSet };
};
