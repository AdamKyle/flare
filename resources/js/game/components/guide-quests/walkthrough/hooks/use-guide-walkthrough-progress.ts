import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useCallback, useRef, useState } from 'react';
import { flushSync } from 'react-dom';

import UseGuideWalkthroughProgressDefinition from './definitions/use-guide-walkthrough-progress-definition';
import { GuideQuestWalkthroughStepDefinition } from '../../api/definitions/guide-quest-walkthrough-definition';
import { useGuideQuestWalkthroughApi } from '../../api/hooks/use-guide-quest-walkthrough-api';
import { GuideWalkthroughAdvanceResult } from '../enums/guide-walkthrough-advance-result';
import { resolveResumeGuideStepIndex } from '../utils/resolve-resume-guide-step-index';

import { useGameData } from 'game-data/hooks/use-game-data';

export const useGuideWalkthroughProgress =
  (): UseGuideWalkthroughProgressDefinition => {
    const { gameData } = useGameData();
    const userId = gameData?.character?.user_id ?? 0;
    const { fetchWalkthrough, saveProgress, abortWalkthroughRequests } =
      useGuideQuestWalkthroughApi(userId);

    const [steps, setSteps] = useState<GuideQuestWalkthroughStepDefinition[]>(
      []
    );
    const [stepIndex, setStepIndex] = useState(0);
    const [activeGuideQuestId, setActiveGuideQuestId] = useState<number | null>(
      null
    );
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const loadRequestRef = useRef(0);

    const resetWalkthrough = useCallback((): void => {
      loadRequestRef.current += 1;
      abortWalkthroughRequests();

      setLoading(false);
      setActiveGuideQuestId(null);
      setSteps([]);
      setStepIndex(0);
    }, [abortWalkthroughRequests]);

    const loadWalkthrough = useCallback(
      async (
        guideQuestId: number,
        startOver: boolean,
        isStepReachable: (step: GuideQuestWalkthroughStepDefinition) => boolean
      ): Promise<boolean> => {
        loadRequestRef.current += 1;
        const loadRequest = loadRequestRef.current;

        setLoading(true);
        setError(null);

        try {
          const walkthrough = await fetchWalkthrough(guideQuestId);

          if (loadRequestRef.current !== loadRequest) {
            return false;
          }

          if (walkthrough.steps.length === 0) {
            setError('This walkthrough has no steps.');

            return false;
          }

          const startIndex = startOver
            ? 0
            : resolveResumeGuideStepIndex(
                walkthrough.steps,
                walkthrough.current_step_id,
                isStepReachable
              );

          await saveProgress(
            guideQuestId,
            walkthrough.steps[startIndex].id,
            false
          );

          if (loadRequestRef.current !== loadRequest) {
            return false;
          }

          setSteps(walkthrough.steps);
          setStepIndex(startIndex);
          setActiveGuideQuestId(guideQuestId);

          return true;
        } catch (requestError) {
          if (axios.isCancel(requestError)) {
            return false;
          }

          if (loadRequestRef.current !== loadRequest) {
            return false;
          }

          setError(
            resolveApiErrorMessage(
              requestError,
              'Unable to start this walkthrough.'
            )
          );

          return false;
        } finally {
          if (loadRequestRef.current === loadRequest) {
            setLoading(false);
          }
        }
      },
      [fetchWalkthrough, saveProgress]
    );

    const advanceToStep = useCallback(
      async (nextIndex: number): Promise<GuideWalkthroughAdvanceResult> => {
        if (activeGuideQuestId === null) {
          return GuideWalkthroughAdvanceResult.CANCELLED;
        }

        const nextStep = steps[nextIndex];

        try {
          if (!nextStep) {
            await saveProgress(activeGuideQuestId, null, true);

            return GuideWalkthroughAdvanceResult.COMPLETED;
          }

          await saveProgress(activeGuideQuestId, nextStep.id, false);

          // Driver resolves the next target immediately, so commit its step first.
          flushSync(() => {
            setStepIndex(nextIndex);
          });

          return GuideWalkthroughAdvanceResult.ADVANCED;
        } catch (requestError) {
          if (axios.isCancel(requestError)) {
            return GuideWalkthroughAdvanceResult.CANCELLED;
          }

          setError(
            resolveApiErrorMessage(
              requestError,
              'Unable to save your walkthrough progress.'
            )
          );

          return GuideWalkthroughAdvanceResult.FAILED;
        }
      },
      [activeGuideQuestId, saveProgress, steps]
    );

    const reportWalkthroughError = useCallback((message: string): void => {
      setError(message);
    }, []);

    const clearWalkthroughError = useCallback((): void => {
      setError(null);
    }, []);

    return {
      steps,
      stepIndex,
      activeGuideQuestId,
      loading,
      error,
      loadWalkthrough,
      advanceToStep,
      resetWalkthrough,
      reportWalkthroughError,
      clearWalkthroughError,
    };
  };
