import React, { ReactNode } from 'react';

import GuideQuestRequirementsProps from './types/guide-quest-requirements-props';
import {
  requirementIconStyles,
  requirementLabelStyles,
} from '../styles/guide-quest-requirement-styles';
import GuideQuestRequirementRowDefinition from '../types/guide-quest-requirement-row-definition';

const GuideQuestRequirements = ({
  rows,
  tone,
}: GuideQuestRequirementsProps): ReactNode => {
  const renderRow = (row: GuideQuestRequirementRowDefinition) => (
    <li key={row.key} className="flex items-start gap-2">
      <i
        className={requirementIconStyles(tone, row.is_done)}
        aria-hidden="true"
      />
      <span className={requirementLabelStyles(tone, row.is_done)}>
        {row.label}
      </span>
      <span className="sr-only">{row.is_done ? ', done' : ', not done'}</span>
    </li>
  );

  if (rows.length === 0) {
    return (
      <p className="text-gray-700 dark:text-gray-300">
        No additional requirements.
      </p>
    );
  }

  return <ul className="flex flex-col gap-2 text-sm">{rows.map(renderRow)}</ul>;
};

export default GuideQuestRequirements;
