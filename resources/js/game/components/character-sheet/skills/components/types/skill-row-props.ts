import CharacterSkillDefinition from '../../api/definitions/character-skill-definition';

export default interface SkillRowProps {
  skill: CharacterSkillDefinition;
  is_selected: boolean;
  kind_label: string | null;
  on_select: (skill: CharacterSkillDefinition) => void;
}
