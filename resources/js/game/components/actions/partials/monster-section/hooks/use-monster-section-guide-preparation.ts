import { useEffect } from 'react';

import UseMonsterSectionGuidePreparationParams from './definitions/use-monster-section-guide-preparation-params';
import { useGuideWalkthrough } from '../../../../guide-quests/walkthrough/hooks/use-guide-walkthrough';
import { GuideTargets } from '../../../../guide-quests/walkthrough/registry/guide-targets';

export const useMonsterSectionGuidePreparation = ({
  on_prepare,
}: UseMonsterSectionGuidePreparationParams): void => {
  const { registerTargetPreparation } = useGuideWalkthrough();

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
};
