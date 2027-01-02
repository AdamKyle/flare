import GuideQuestDefinition from '../../api/definitions/guide-quest-definition';
import { BatchCraftedItemProgressDefinition } from '../../api/definitions/guide-quest-response-definition';

export default interface GuideQuestRequirementsProps {
  quest: GuideQuestDefinition;
  completed_requirements: string[];
  batch_crafted_item_requirements: BatchCraftedItemProgressDefinition[];
}
