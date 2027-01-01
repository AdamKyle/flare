import CharacterSkillDefinition from '../../api/definitions/character-skill-definition';

export default interface SkillListPanelProps {
  skills: CharacterSkillDefinition[];
  search_text: string;
  selected_skill_id: number | null;
  resolve_kind_label: (skill: CharacterSkillDefinition) => string | null;
  on_search_change: (value: string) => void;
  on_clear_search: () => void;
  on_select_skill: (skill: CharacterSkillDefinition) => void;
}
