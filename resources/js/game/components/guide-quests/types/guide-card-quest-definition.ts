import GuideQuestRequirementRowDefinition from './guide-quest-requirement-row-definition';
import GuideQuestDefinition from '../api/definitions/guide-quest-definition';

export default interface GuideCardQuestDefinition {
  quest: GuideQuestDefinition;
  can_hand_in: boolean;
  rows: GuideQuestRequirementRowDefinition[];
}
