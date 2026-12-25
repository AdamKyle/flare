import GuideQuestResponseDefinition from '../../api/definitions/guide-quest-response-definition';

export default interface LoadedGuideQuestFormProps {
  guideQuestId: number;
  data: GuideQuestResponseDefinition;
  updateGuideQuest: (data: GuideQuestResponseDefinition) => void;
}
