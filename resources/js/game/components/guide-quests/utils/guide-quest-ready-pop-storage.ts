const guideQuestReadyPopKey = (
  characterId: number,
  guideQuestId: number
): string => `guide-quest-ready-pop:${characterId}:${guideQuestId}`;

/**
 * Unreadable storage counts as played so the pop never repeats on every open.
 */
export const hasPlayedGuideQuestReadyPop = (
  characterId: number,
  guideQuestId: number
): boolean => {
  try {
    return (
      window.localStorage.getItem(
        guideQuestReadyPopKey(characterId, guideQuestId)
      ) === '1'
    );
  } catch {
    return true;
  }
};

export const markGuideQuestReadyPopPlayed = (
  characterId: number,
  guideQuestId: number
): void => {
  try {
    window.localStorage.setItem(
      guideQuestReadyPopKey(characterId, guideQuestId),
      '1'
    );
  } catch {
    return;
  }
};
