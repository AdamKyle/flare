import UseClassRankRestrictionDefinition from './definitions/use-class-rank-restriction-definition';

import { useGameData } from 'game-data/hooks/use-game-data';

export const useClassRankRestriction =
  (): UseClassRankRestrictionDefinition => {
    const { gameData } = useGameData();

    const restrictionMessage =
      gameData?.character?.automation_restrictions?.class_ranks ?? null;

    return {
      is_restricted: restrictionMessage !== null,
      restriction_message: restrictionMessage,
    };
  };
