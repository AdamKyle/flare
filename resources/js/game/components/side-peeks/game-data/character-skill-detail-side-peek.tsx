import React, { ReactNode } from 'react';

import CharacterSkillDetailSidePeekProps from './types/character-skill-detail-side-peek-props';
import CharacterSkillDetailBody from '../../character-sheet/skills/components/character-skill-detail-body';

const CharacterSkillDetailSidePeek = ({
  character_id,
  skill_id,
  current_training_skill,
  on_training_skills_changed,
  on_training_result,
}: CharacterSkillDetailSidePeekProps): ReactNode => {
  return (
    <CharacterSkillDetailBody
      character_id={character_id}
      skill_id={skill_id}
      current_training_skill={current_training_skill}
      on_training_skills_changed={on_training_skills_changed}
      on_training_result={on_training_result}
    />
  );
};

export default CharacterSkillDetailSidePeek;
