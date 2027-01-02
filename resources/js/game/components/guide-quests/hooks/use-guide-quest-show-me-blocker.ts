import { resolveExplorationSetupGuideBlocker } from '../../actions/partials/monster-section/utils/resolve-exploration-setup-guide-blocker';
import GuideQuestDefinition from '../api/definitions/guide-quest-definition';
import { useGuideWalkthrough } from '../walkthrough/hooks/use-guide-walkthrough';
import { GuideTargets } from '../walkthrough/registry/guide-targets';

import { useGameData } from 'game-data/hooks/use-game-data';

export const useGuideQuestShowMeBlocker = (
  quest: GuideQuestDefinition | null
): string | null => {
  const { gameData } = useGameData();
  const { target_blockers: targetBlockers } = useGuideWalkthrough();

  const character = gameData?.character ?? null;
  const opensExploration =
    quest?.walkthrough_targets.includes(GuideTargets.EXPLORATION_OPEN) ?? false;

  if (!opensExploration) {
    return null;
  }

  return (
    targetBlockers[GuideTargets.EXPLORATION_OPEN] ??
    resolveExplorationSetupGuideBlocker({
      active_automation_name: character?.active_automation?.name ?? null,
      is_exploration_panel_visible: false,
      is_delve_panel_visible: false,
      is_at_delve_location: character?.is_at_delve_location ?? false,
    })
  );
};
