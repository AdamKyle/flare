import {
  GuideTarget,
  GuideTargets,
} from '../../../../../guide-quests/walkthrough/registry/guide-targets';

const RESULTS_TAB_INDEX_BY_GUIDE_TARGET: Partial<Record<GuideTarget, number>> =
  {
    [GuideTargets.EXPLORATION_PROGRESS]: 0,
    [GuideTargets.EXPLORATION_CURRENCIES]: 1,
    [GuideTargets.EXPLORATION_COMBAT_SUMMARY]: 2,
  };

export const resolveExplorationResultsTabIndex = (
  activeGuideTarget: GuideTarget | null
): number | null => {
  if (activeGuideTarget === null) {
    return null;
  }

  return RESULTS_TAB_INDEX_BY_GUIDE_TARGET[activeGuideTarget] ?? null;
};
