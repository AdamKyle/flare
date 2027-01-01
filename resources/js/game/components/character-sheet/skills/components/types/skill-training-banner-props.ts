import CharacterSkillDefinition from '../../api/definitions/character-skill-definition';

export default interface SkillTrainingBannerProps {
  training_skill: CharacterSkillDefinition | null;
  restriction_message: string | null;
  is_stopping: boolean;
  on_change_skill: () => void;
  on_stop_training: (skill: CharacterSkillDefinition) => void;
}
