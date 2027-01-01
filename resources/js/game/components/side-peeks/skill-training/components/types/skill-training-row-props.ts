import CharacterSkillDefinition from '../../../../character-sheet/skills/api/definitions/character-skill-definition';

export default interface SkillTrainingRowProps {
  skill: CharacterSkillDefinition;
  is_disabled: boolean;
  on_train: (skill: CharacterSkillDefinition) => void;
  on_stop: (skill: CharacterSkillDefinition) => void;
}
