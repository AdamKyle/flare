import React, { ReactNode } from 'react';

import GuideQuestRequirementsProgressProps from './types/guide-quest-requirements-progress-props';

import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';
import ProgressBar from 'ui/progress/progress-bar';

const GuideQuestRequirementsProgress = ({
  rows,
  label_id,
}: GuideQuestRequirementsProgressProps): ReactNode => {
  const totalRequirements = rows.length;
  const doneRequirements = rows.filter((row) => row.is_done).length;

  if (totalRequirements === 0) {
    return null;
  }

  return (
    <ProgressBar
      value={doneRequirements}
      max={totalRequirements}
      label="Requirements"
      value_label={`${doneRequirements} / ${totalRequirements}`}
      variant={ProgressBarVariant.DE_YORK}
      aria_labelledby={label_id}
      additional_css="mb-3"
    />
  );
};

export default GuideQuestRequirementsProgress;
