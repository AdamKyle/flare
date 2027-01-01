import CharacterSkillDefinition from '../../api/definitions/character-skill-definition';
import SkillDetailDefinition from '../../api/definitions/skill-detail-definition';

export default interface SkillTrainingFormProps {
  skill: SkillDetailDefinition;
  submitting: boolean;
  error: string | null;
  success_message: string | null;
  on_train: (xpPercentage: number) => void;
  on_cancel: () => void;
  current_training_skill: CharacterSkillDefinition | null;
}
