import { useEventSystem } from 'event-system/hooks/use-event-system';
import { useEffect, useState } from 'react';

import { GuideQuestEventTypes } from '../event-types/guide-quest-event-types';
import UseManageGuideQuestsVisibilityDefinition from './definitions/use-manage-guide-quests-visibility-definition';

export const useManageGuideQuestsVisibility =
  (): UseManageGuideQuestsVisibilityDefinition => {
    const eventSystem = useEventSystem();

    const [showGuideQuests, setShowGuideQuests] = useState(false);

    const manageGuideQuestsEmitter = eventSystem.fetchOrCreateEventEmitter<{
      [key: string]: boolean;
    }>(GuideQuestEventTypes.OPEN_GUIDE_QUEST);

    useEffect(() => {
      const updateVisibility = (visible: boolean) => {
        setShowGuideQuests(visible);
      };

      manageGuideQuestsEmitter.on(
        GuideQuestEventTypes.OPEN_GUIDE_QUEST,
        updateVisibility
      );

      return () => {
        manageGuideQuestsEmitter.off(
          GuideQuestEventTypes.OPEN_GUIDE_QUEST,
          updateVisibility
        );
      };
    }, [manageGuideQuestsEmitter]);

    const openGuideQuestsScreen = () => {
      manageGuideQuestsEmitter.emit(
        GuideQuestEventTypes.OPEN_GUIDE_QUEST,
        true
      );
    };

    const closeGuideQuestsScreen = () => {
      manageGuideQuestsEmitter.emit(
        GuideQuestEventTypes.OPEN_GUIDE_QUEST,
        false
      );
    };

    return {
      showGuideQuests,
      openGuideQuestsScreen,
      closeGuideQuestsScreen,
    };
  };
