import { useEventSystem } from 'event-system/hooks/use-event-system';
import { useCallback, useEffect, useState } from 'react';

import UseManageGuideCardVisibilityDefinition from './definitions/use-manage-guide-card-visibility-definition';
import { useGuideQuestData } from './use-guide-quest-data';
import { MOBILE_LAYOUT_MAX_WIDTH } from '../../actions/partials/actions/constants/mobile-layout-max-width';
import { GuideQuestEventTypes } from '../event-types/guide-quest-event-types';

export const useManageGuideCardVisibility =
  (): UseManageGuideCardVisibilityDefinition => {
    const eventSystem = useEventSystem();
    const { data } = useGuideQuestData();

    const [isOpen, setIsOpen] = useState<boolean>(
      () => window.innerWidth > MOBILE_LAYOUT_MAX_WIDTH
    );

    const guideCardEmitter = eventSystem.fetchOrCreateEventEmitter<{
      [key: string]: boolean;
    }>(GuideQuestEventTypes.OPEN_GUIDE_CARD);

    const isGuideAvailable =
      (data?.guide_enabled ?? false) && (data?.quests.length ?? 0) > 0;

    useEffect(() => {
      const updateVisibility = (visible: boolean) => {
        setIsOpen(visible);
      };

      guideCardEmitter.on(
        GuideQuestEventTypes.OPEN_GUIDE_CARD,
        updateVisibility
      );

      return () => {
        guideCardEmitter.off(
          GuideQuestEventTypes.OPEN_GUIDE_CARD,
          updateVisibility
        );
      };
    }, [guideCardEmitter]);

    const openGuideCard = useCallback(() => {
      guideCardEmitter.emit(GuideQuestEventTypes.OPEN_GUIDE_CARD, true);
    }, [guideCardEmitter]);

    const closeGuideCard = useCallback(() => {
      guideCardEmitter.emit(GuideQuestEventTypes.OPEN_GUIDE_CARD, false);
    }, [guideCardEmitter]);

    const toggleGuideCard = useCallback(() => {
      guideCardEmitter.emit(GuideQuestEventTypes.OPEN_GUIDE_CARD, !isOpen);
    }, [guideCardEmitter, isOpen]);

    return {
      is_open: isOpen,
      is_visible: isOpen && isGuideAvailable,
      is_guide_available: isGuideAvailable,
      openGuideCard,
      closeGuideCard,
      toggleGuideCard,
    };
  };
