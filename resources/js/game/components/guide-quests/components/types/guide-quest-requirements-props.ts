import { GuideQuestRequirementTone } from '../../enums/guide-quest-requirement-tone';
import GuideQuestRequirementRowDefinition from '../../types/guide-quest-requirement-row-definition';

export default interface GuideQuestRequirementsProps {
  rows: GuideQuestRequirementRowDefinition[];
  tone: GuideQuestRequirementTone;
}
