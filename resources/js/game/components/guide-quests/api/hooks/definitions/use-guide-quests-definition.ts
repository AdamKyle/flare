import GuideQuestHandInResultDefinition from './guide-quest-hand-in-result-definition';
import GuideQuestResponseDefinition from '../../definitions/guide-quest-response-definition';

export default interface UseGuideQuestsDefinition {
  data: GuideQuestResponseDefinition | null;
  error: string | null;
  loading: boolean;
  initial_load_complete: boolean;
  handing_in: boolean;
  hand_in_result: GuideQuestHandInResultDefinition | null;
  fetchGuideQuests: () => Promise<void>;
  handInGuideQuest: (guideQuestId: number) => Promise<void>;
  clearHandInResult: () => void;
}
