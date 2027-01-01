import { ReactNode } from 'react';

import CharacterSkillDefinition from '../../api/definitions/character-skill-definition';

export default interface SkillRowListProps {
  skills: CharacterSkillDefinition[];
  selected_skill_id: number | null;
  resolve_kind_label: (skill: CharacterSkillDefinition) => string | null;
  on_select_skill: (skill: CharacterSkillDefinition) => void;
  empty_state: ReactNode;
}
