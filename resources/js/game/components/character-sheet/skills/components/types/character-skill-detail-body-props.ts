import CharacterSkillDefinition from '../../api/definitions/character-skill-definition';

export default interface CharacterSkillDetailBodyProps {
  character_id: number;
  skill_id: number;
  on_training_skills_changed: (
    trainingSkills: CharacterSkillDefinition[]
  ) => void;
  on_training_result?: (message: string) => void;
  current_training_skill: CharacterSkillDefinition | null;
}
