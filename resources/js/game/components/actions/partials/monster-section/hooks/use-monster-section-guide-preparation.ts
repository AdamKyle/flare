import { useEffect } from 'react';

import UseMonsterSectionGuidePreparationParams from './definitions/use-monster-section-guide-preparation-params';
import { useGuideWalkthrough } from '../../../../guide-quests/walkthrough/hooks/use-guide-walkthrough';
import { GuideTargets } from '../../../../guide-quests/walkthrough/registry/guide-targets';

export const useMonsterSectionGuidePreparation = ({
  on_prepare,
  exploration_setup_blocker,
}: UseMonsterSectionGuidePreparationParams): void => {
  const { registerTargetPreparation, reportTargetBlocker } =
    useGuideWalkthrough();

  useEffect(() => {
    const unregisterFight = registerTargetPreparation(
      GuideTargets.MANUAL_FIGHT_INITIATE,
      on_prepare
    );
    const unregisterExploration = registerTargetPreparation(
      GuideTargets.EXPLORATION_OPEN,
      on_prepare
    );

    return () => {
      unregisterFight();
      unregisterExploration();
    };
  }, [on_prepare, registerTargetPreparation]);

  useEffect(() => {
    reportTargetBlocker(
      GuideTargets.EXPLORATION_OPEN,
      exploration_setup_blocker
    );
  }, [exploration_setup_blocker, reportTargetBlocker]);

  useEffect(
    () => () => reportTargetBlocker(GuideTargets.EXPLORATION_OPEN, null),
    [reportTargetBlocker]
  );
};
