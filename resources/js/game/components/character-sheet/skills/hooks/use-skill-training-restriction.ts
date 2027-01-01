import UseSkillTrainingRestrictionDefinition from './definitions/use-skill-training-restriction-definition';

import { useGameData } from 'game-data/hooks/use-game-data';

export const useSkillTrainingRestriction =
  (): UseSkillTrainingRestrictionDefinition => {
    const { gameData } = useGameData();

    const restrictionMessage =
      gameData?.character?.automation_restrictions?.player_skills ?? null;

    return {
      is_restricted: restrictionMessage !== null,
      restriction_message: restrictionMessage,
    };
  };
