import CharacterSkillDefinition from '../../../character-sheet/skills/api/definitions/character-skill-definition';

const GUIDE_TRAINING_SKILL_NAME = 'Accuracy';
const GUIDE_TRAINING_XP_SHARE = 0.1;

export const isGuideSkillTrainingStarted = (
  trainingSkills: CharacterSkillDefinition[]
): boolean => {
  const guideSkill = trainingSkills.find(
    (trainingSkill) => trainingSkill.name === GUIDE_TRAINING_SKILL_NAME
  );

  if (!guideSkill?.is_training) {
    return false;
  }

  return (
    Math.abs(guideSkill.xp_towards - GUIDE_TRAINING_XP_SHARE) < Number.EPSILON
  );
};
