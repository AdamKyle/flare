import { Screens } from 'configuration/screen-manager/screen-manager-constants';
import {
  useBindScreen,
  useScreenNavigation,
} from 'configuration/screen-manager/screen-manager-kit';
import { ScreenPropsOf } from 'configuration/screen-manager/screen-manager-props';
import { useEffect, useRef } from 'react';

import { useGuideQuestData } from '../../components/guide-quests/hooks/use-guide-quest-data';
import { useManageGuideCardVisibility } from '../../components/guide-quests/hooks/use-manage-guide-card-visibility';
import { useManageGuideQuestsVisibility } from '../../components/guide-quests/hooks/use-manage-guide-quests-visibility';
import {
  hasSeenGuideQuest,
  markGuideQuestSeen,
} from '../../components/guide-quests/utils/guide-quest-seen-storage';
import { hasUnseenGuideQuest } from '../../components/guide-quests/utils/has-unseen-guide-quest';
import { useGuideWalkthrough } from '../../components/guide-quests/walkthrough/hooks/use-guide-walkthrough';

import { useGameData } from 'game-data/hooks/use-game-data';

const BindGuideQuestsSection = () => {
  const { pop } = useScreenNavigation();
  const { closeGuideQuestsScreen, openGuideQuestsScreen, showGuideQuests } =
    useManageGuideQuestsVisibility();

  const activeRef = useRef(false);
  const autoOpenedRef = useRef(false);
  const { gameData } = useGameData();
  const characterId = gameData?.character?.id ?? 0;
  const { data, loading } = useGuideQuestData();
  const { error: walkthroughError } = useGuideWalkthrough();
  const { openGuideCard } = useManageGuideCardVisibility();
  const hasGuideQuestReadyToHandIn =
    data?.can_hand_in.some((quest) => quest.can_hand_in) ?? false;
  const isGuideEnabled = data?.guide_enabled ?? false;

  useEffect(() => {
    if (!hasGuideQuestReadyToHandIn || !isGuideEnabled) {
      return;
    }

    openGuideCard();
  }, [hasGuideQuestReadyToHandIn, isGuideEnabled, openGuideCard]);

  useEffect(() => {
    if (!walkthroughError) {
      return;
    }

    openGuideCard();
  }, [openGuideCard, walkthroughError]);

  useEffect(() => {
    if (!showGuideQuests || loading || characterId <= 0 || !data) {
      return;
    }

    data.quests
      .filter((quest) => !hasSeenGuideQuest(characterId, quest.id))
      .forEach((quest) => markGuideQuestSeen(characterId, quest.id));
  }, [characterId, data, loading, showGuideQuests]);

  useEffect(() => {
    if (autoOpenedRef.current || loading || characterId <= 0 || !data) {
      return;
    }

    if (!data.guide_enabled || !hasUnseenGuideQuest(characterId, data.quests)) {
      return;
    }

    autoOpenedRef.current = true;
    openGuideQuestsScreen();
  }, [characterId, data, loading, openGuideQuestsScreen]);

  useBindScreen({
    when: showGuideQuests,
    to: Screens.GUIDE_QUESTS,
    props: (): ScreenPropsOf<typeof Screens.GUIDE_QUESTS> => ({
      on_close: () => {
        if (activeRef.current) {
          pop();
        }
        closeGuideQuestsScreen();
        activeRef.current = false;
      },
    }),
    mode: 'push',
    dedupeKey: 'guide-quests',
  });

  return null;
};

export default BindGuideQuestsSection;
