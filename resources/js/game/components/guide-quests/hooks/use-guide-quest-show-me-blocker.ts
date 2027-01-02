import GuideQuestDefinition from '../api/definitions/guide-quest-definition';
import { GuideTargets } from '../walkthrough/registry/guide-targets';

import { AutomationType } from 'game-data/api-data-definitions/character/automation-type';
import { useGameData } from 'game-data/hooks/use-game-data';

const BLOCKING_AUTOMATION_TYPES: AutomationType[] = [
  AutomationType.DELVE,
  AutomationType.FACTION_LOYALTY,
];

export const useGuideQuestShowMeBlocker = (
  quest: GuideQuestDefinition | null
): string | null => {
  const { gameData } = useGameData();

  const character = gameData?.character ?? null;
  const activeAutomation = character?.active_automation ?? null;
  const opensExploration =
    quest?.walkthrough_targets.includes(GuideTargets.EXPLORATION_OPEN) ?? false;

  if (!opensExploration) {
    return null;
  }

  if (
    activeAutomation !== null &&
    BLOCKING_AUTOMATION_TYPES.includes(activeAutomation.type)
  ) {
    return `We can't show you this while you have ${activeAutomation.name} running. Stop it first, then try Show me again.`;
  }

  if (character?.is_at_delve_location) {
    return "We can't show you this while you are at a Delve location. Move off it first, then try Show me again.";
  }

  return null;
};
