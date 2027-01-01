import React, { ReactNode } from 'react';

import SkillRow from './skill-row';
import SkillRowListProps from './types/skill-row-list-props';
import CharacterSkillDefinition from '../api/definitions/character-skill-definition';
import { SKILL_LIST_BATCH_SIZE } from '../constants/skill-list-constants';

import { useProgressiveList } from 'ui/infinite-scroll/hooks/use-progressive-list';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';

const SkillRowList = ({
  skills,
  selected_skill_id: selectedSkillId,
  resolve_kind_label: resolveKindLabel,
  on_select_skill: onSelectSkill,
  empty_state: emptyState,
}: SkillRowListProps): ReactNode => {
  const { visible_count: visibleCount, handle_scroll: handleScroll } =
    useProgressiveList({
      total_items: skills.length,
      batch_size: SKILL_LIST_BATCH_SIZE,
      initial_count: SKILL_LIST_BATCH_SIZE,
    });

  const visibleSkills = skills.slice(0, visibleCount);

  const renderSkill = (skill: CharacterSkillDefinition) => (
    <li key={skill.id}>
      <SkillRow
        skill={skill}
        is_selected={skill.id === selectedSkillId}
        kind_label={resolveKindLabel(skill)}
        on_select={onSelectSkill}
      />
    </li>
  );

  if (skills.length === 0) {
    return emptyState;
  }

  return (
    <InfiniteScroll height_class="max-h-96" handle_scroll={handleScroll}>
      <ul className="flex flex-col gap-1 rounded-md border border-gray-200 p-1 dark:border-gray-700">
        {visibleSkills.map(renderSkill)}
      </ul>
      <p className="sr-only" role="status" aria-live="polite">
        Showing {visibleSkills.length} of {skills.length} skills.
      </p>
    </InfiniteScroll>
  );
};

export default SkillRowList;
