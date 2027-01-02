import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios, { AxiosRequestConfig } from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import GuideQuestResponseDefinition from '../definitions/guide-quest-response-definition';
import { GuideQuestApiUrls } from '../enums/guide-quest-api-urls';
import GuideQuestHandInResultDefinition from './definitions/guide-quest-hand-in-result-definition';
import UseGuideQuestsDefinition from './definitions/use-guide-quests-definition';

export const useGuideQuests = (userId: number): UseGuideQuestsDefinition => {
  const { apiHandler, getUrl } = useApiHandler();
  const [data, setData] = useState<GuideQuestResponseDefinition | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [fetching, setFetching] = useState(userId > 0);
  const [handingIn, setHandingIn] = useState(false);
  const [handInResult, setHandInResult] =
    useState<GuideQuestHandInResultDefinition | null>(null);

  const fetchControllerRef = useRef<AbortController | null>(null);
  const handInControllerRef = useRef<AbortController | null>(null);

  const loading = fetching && data === null;
  const initialLoadComplete = data !== null || error !== null;

  useEffect(() => {
    return () => {
      const activeControllers = [
        fetchControllerRef.current,
        handInControllerRef.current,
      ];

      fetchControllerRef.current = null;
      handInControllerRef.current = null;
      activeControllers.forEach((controller) => controller?.abort());
    };
  }, []);

  const fetchGuideQuests = useCallback(async (): Promise<void> => {
    if (userId <= 0) {
      return;
    }

    fetchControllerRef.current?.abort();
    const controller = new AbortController();
    fetchControllerRef.current = controller;

    setFetching(true);
    setError(null);

    try {
      const result = await apiHandler.get<
        GuideQuestResponseDefinition,
        AxiosRequestConfig
      >(getUrl(GuideQuestApiUrls.CURRENT, { user: userId }), {
        signal: controller.signal,
      });

      if (fetchControllerRef.current !== controller) {
        return;
      }

      setData(result);
    } catch (requestError) {
      if (axios.isCancel(requestError)) {
        return;
      }

      if (fetchControllerRef.current !== controller) {
        return;
      }

      setError(
        resolveApiErrorMessage(
          requestError,
          'Unable to load Guide Quests right now.'
        )
      );
    } finally {
      if (fetchControllerRef.current === controller) {
        fetchControllerRef.current = null;
        setFetching(false);
      }
    }
  }, [apiHandler, getUrl, userId]);

  useEffect(() => {
    void fetchGuideQuests();
  }, [fetchGuideQuests]);

  const handInGuideQuest = useCallback(
    async (guideQuestId: number): Promise<void> => {
      if (handInControllerRef.current) {
        return;
      }

      const handedInQuest =
        data?.quests.find((quest) => quest.id === guideQuestId) ?? null;
      const controller = new AbortController();
      handInControllerRef.current = controller;

      setHandingIn(true);
      setError(null);
      setHandInResult(null);

      try {
        const result = await apiHandler.post<
          GuideQuestResponseDefinition,
          AxiosRequestConfig,
          Record<string, never>
        >(
          getUrl(GuideQuestApiUrls.HAND_IN, {
            user: userId,
            guideQuest: guideQuestId,
          }),
          {},
          { signal: controller.signal }
        );

        if (handInControllerRef.current !== controller) {
          return;
        }

        setData(result);

        if (handedInQuest && result.message) {
          setHandInResult({ message: result.message, quest: handedInQuest });
        }
      } catch (requestError) {
        if (axios.isCancel(requestError)) {
          return;
        }

        if (handInControllerRef.current !== controller) {
          return;
        }

        setError(
          resolveApiErrorMessage(
            requestError,
            'Unable to hand in this Guide Quest.'
          )
        );
      } finally {
        if (handInControllerRef.current === controller) {
          handInControllerRef.current = null;
          setHandingIn(false);
        }
      }
    },
    [apiHandler, data, getUrl, userId]
  );

  const clearHandInResult = useCallback((): void => {
    setHandInResult(null);
  }, []);

  return {
    data,
    error,
    loading,
    initial_load_complete: initialLoadComplete,
    handing_in: handingIn,
    hand_in_result: handInResult,
    fetchGuideQuests,
    handInGuideQuest,
    clearHandInResult,
  };
};
