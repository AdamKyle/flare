import { useEffect, useState } from 'react';

import {
  hasPlayedGuideQuestReadyPop,
  markGuideQuestReadyPopPlayed,
} from '../utils/guide-quest-ready-pop-storage';

import { useGameData } from 'game-data/hooks/use-game-data';

export const useGuideCardReadyPop = (
  guideQuestId: number | null,
  isReady: boolean
): boolean => {
  const { gameData } = useGameData();
  const [poppingQuestId, setPoppingQuestId] = useState<number | null>(null);

  const characterId = gameData?.character?.id ?? null;

  useEffect(() => {
    if (!isReady || guideQuestId === null || characterId === null) {
      return;
    }

    if (hasPlayedGuideQuestReadyPop(characterId, guideQuestId)) {
      return;
    }

    markGuideQuestReadyPopPlayed(characterId, guideQuestId);
    setPoppingQuestId(guideQuestId);
  }, [characterId, guideQuestId, isReady]);

  return isReady && guideQuestId !== null && poppingQuestId === guideQuestId;
};
