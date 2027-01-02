import { buildGuideQuestRequirementRows } from './build-guide-quest-requirement-rows';
import GuideQuestResponseDefinition from '../api/definitions/guide-quest-response-definition';
import GuideCardQuestDefinition from '../types/guide-card-quest-definition';

export const resolveGuideCardQuest = (
  data: GuideQuestResponseDefinition | null
): GuideCardQuestDefinition | null => {
  if (!data) {
    return null;
  }

  const readyQuestId =
    data.can_hand_in.find((entry) => entry.can_hand_in)?.quest_id ?? null;
  const quest =
    data.quests.find((entry) => entry.id === readyQuestId) ??
    data.quests[0] ??
    null;

  if (!quest) {
    return null;
  }

  const completed = data.completed_requirements.find(
    (entry) => entry.quest_id === quest.id
  );

  return {
    quest,
    can_hand_in: quest.id === readyQuestId,
    rows: buildGuideQuestRequirementRows(
      quest,
      completed?.completed_requirements ?? [],
      completed?.required_batch_crafted_item_requirements ?? []
    ),
  };
};
