import { hasSeenGuideQuest } from './guide-quest-seen-storage';
import GuideQuestDefinition from '../api/definitions/guide-quest-definition';

export const hasUnseenGuideQuest = (
  characterId: number,
  quests: GuideQuestDefinition[]
): boolean => quests.some((quest) => !hasSeenGuideQuest(characterId, quest.id));
