import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';
import { useActivityTimeout } from 'api-handler/hooks/use-activity-timeout';
import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import axios, { AxiosError } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseSetActionApiParams from './definitions/use-set-action-api-params';
import UseSetItemsActionApiDefinition from './definitions/use-set-items-action-api-definition';
import { SetItemAction } from '../../enums/set-item-action';
import {
  isSelectedSetItemAction,
  resolveSetItemActionUrl,
} from '../../utils/resolve-set-item-action-url';
import SetActionResponseDefinition from '../definitions/set-action-response-definition';
import SetItemsActionRequestDefinition from '../definitions/set-items-action-request-definition';
import { resolveSetActionError } from '../utils/resolve-set-action-error';

export const useSetItemsActionApi = ({
  character_id,
  on_success,
}: UseSetActionApiParams): UseSetItemsActionApiDefinition => {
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

  const runSetItemsAction = useCallback(
    async (
      action: SetItemAction,
      setId: number,
      slotIds: number[]
    ): Promise<void> => {
      if (abortControllerRef.current !== null) {
        return;
      }

      const controller = new AbortController();
      abortControllerRef.current = controller;

      const sendsSlotIds = isSelectedSetItemAction(action);
      const request: SetItemsActionRequestDefinition = sendsSlotIds
        ? { set_id: setId, slot_ids: slotIds }
        : { set_id: setId };

      setLoading(true);
      setError(null);

      try {
        const response = await apiHandler.post<
          SetActionResponseDefinition,
          never,
          SetItemsActionRequestDefinition
        >(
          getUrl(resolveSetItemActionUrl(action), { character: character_id }),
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
          resolveSetActionError(
            requestError,
            'Unable to complete the action on the set items.'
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

  return { loading, error, runSetItemsAction };
};
