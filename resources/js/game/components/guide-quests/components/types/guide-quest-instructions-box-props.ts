import { ReactNode } from 'react';

import GuideQuestDefinition from '../../api/definitions/guide-quest-definition';

export default interface GuideQuestInstructionsBoxProps {
  quest: GuideQuestDefinition;
  can_hand_in: boolean;
  actions: ReactNode;
}
