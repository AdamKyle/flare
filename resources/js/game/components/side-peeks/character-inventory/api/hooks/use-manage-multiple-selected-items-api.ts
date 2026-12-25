import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import axios, { AxiosError, AxiosRequestConfig, AxiosResponse } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseManageMultipleSelectedItemsApiParams from './definitions/use-manage-multiple-selected-items-api-params';
import UseManageMultipleSelectedItemsDefinition from './definitions/use-manage-multiple-selected-items-definition';
import UseManageMultipleSelectedItemsResponse from './definitions/use-manage-multiple-selected-items-response';
import { ItemSelectedType } from '../../types/item-selected-type';

export const useManageMultipleSelectedItemsApi =
  (): UseManageMultipleSelectedItemsDefinition => {
    const { apiHandler, getUrl } = useApiHandler();
    const [loading, setLoading] = useState(false);
    const [error, setError] =
      useState<UseManageMultipleSelectedItemsDefinition['error']>(null);
    const [successMessage, setSuccessMessage] = useState<string | null>(null);
    const abortControllerRef = useRef<AbortController | null>(null);

    useEffect(() => {
      return () => {
        const activeController = abortControllerRef.current;

        abortControllerRef.current = null;
        activeController?.abort();
      };
    }, []);

    const processApiCall = useCallback(
      async (
        url: string,
        params: ItemSelectedType,
        onSuccess: UseManageMultipleSelectedItemsApiParams['onSuccess'],
        onError: UseManageMultipleSelectedItemsApiParams['onError']
      ): Promise<void> => {
        abortControllerRef.current?.abort();
        const controller = new AbortController();
        abortControllerRef.current = controller;

        setLoading(true);
        setError(null);
        setSuccessMessage(null);

        try {
          const result = await apiHandler.post<
            UseManageMultipleSelectedItemsResponse,
            AxiosRequestConfig<
              AxiosResponse<UseManageMultipleSelectedItemsResponse>
            >,
            ItemSelectedType
          >(
            url,
            {
              mode: params.mode,
              ids: params.ids,
            },
            { signal: controller.signal }
          );

          if (abortControllerRef.current !== controller) {
            return;
          }

          onSuccess(result.inventory_count);
          setSuccessMessage(result.message);
        } catch (requestError) {
          if (axios.isCancel(requestError)) {
            return;
          }

          if (abortControllerRef.current !== controller) {
            return;
          }

          onError?.();

          if (
            requestError instanceof AxiosError &&
            requestError.response?.data
          ) {
            setError(requestError.response.data);

            return;
          }

          setError({ message: 'Unable to update the selected items.' });
        } finally {
          if (abortControllerRef.current === controller) {
            abortControllerRef.current = null;
            setLoading(false);
          }
        }
      },
      [apiHandler]
    );

    const handleSelection = useCallback(
      (params: UseManageMultipleSelectedItemsApiParams): void => {
        const url = getUrl(params.url, { character: params.character_id });

        void processApiCall(
          url,
          params.apiParams,
          params.onSuccess,
          params.onError
        );
      },
      [getUrl, processApiCall]
    );

    return { handleSelection, error, successMessage, loading };
  };
