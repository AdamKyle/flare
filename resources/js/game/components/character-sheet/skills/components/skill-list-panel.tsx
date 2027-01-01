import React, { ReactNode, useId } from 'react';

import SkillRowList from './skill-row-list';
import SkillListPanelProps from './types/skill-list-panel-props';
import { filterSkillsByName } from '../utils/filter-skills-by-name';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import EmptyState from 'ui/empty-state/empty-state';
import Input from 'ui/input/input';

const SkillListPanel = ({
  skills,
  search_text: searchText,
  selected_skill_id: selectedSkillId,
  resolve_kind_label: resolveKindLabel,
  on_search_change: onSearchChange,
  on_clear_search: onClearSearch,
  on_select_skill: onSelectSkill,
}: SkillListPanelProps): ReactNode => {
  const searchId = useId();

  const visibleSkills = filterSkillsByName(skills, searchText);

  const renderEmptyState = (): ReactNode => {
    if (searchText.trim() === '') {
      return (
        <EmptyState
          icon_class="ra ra-book"
          title="No skills here"
          text="Skills of this kind show here once your character has them."
        />
      );
    }

    return (
      <EmptyState
        icon_class="fas fa-search"
        title="No skills found"
        text={`No skill names match "${searchText}". Check the spelling or clear the search.`}
        actions={[
          {
            label: 'Clear search',
            variant: ButtonVariant.PRIMARY,
            on_click: onClearSearch,
          },
        ]}
      />
    );
  };

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-col gap-1">
        <label
          htmlFor={searchId}
          className="text-sm font-medium text-gray-800 dark:text-gray-200"
        >
          Search skills by name
        </label>
        <Input
          id={searchId}
          on_change={onSearchChange}
          value={searchText}
          place_holder="Skill name"
          clearable
        />
      </div>
      <SkillRowList
        skills={visibleSkills}
        selected_skill_id={selectedSkillId}
        resolve_kind_label={resolveKindLabel}
        on_select_skill={onSelectSkill}
        empty_state={renderEmptyState()}
      />
    </div>
  );
};

export default SkillListPanel;
