import React, { ReactNode } from 'react';

import SkillTrainingRowProps from './types/skill-training-row-props';
import { formatXpShare } from '../../../character-sheet/skills/utils/format-xp-share';

import { formatNumberWithCommas } from 'game-utils/format-number';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const SkillTrainingRow = ({
  skill,
  is_disabled,
  on_train,
  on_stop,
}: SkillTrainingRowProps): ReactNode => {
  const handleTrain = (): void => {
    on_train(skill);
  };

  const handleStop = (): void => {
    on_stop(skill);
  };

  const renderAction = (): ReactNode => {
    if (skill.is_training) {
      return (
        <>
          <span className="text-terracotta-700 dark:text-terracotta-300 text-sm font-semibold">
            Training {formatXpShare(skill.xp_towards)}
          </span>
          <Button
            label="Stop"
            aria_label={`Stop training ${skill.name}`}
            variant={ButtonVariant.DANGER}
            disabled={is_disabled}
            on_click={handleStop}
          />
        </>
      );
    }

    if (skill.is_locked) {
      return (
        <span className="text-mango-tango-900 dark:text-mango-tango-300 flex items-center gap-1 text-xs font-medium">
          <i className="fas fa-lock" aria-hidden="true" />
          Locked
        </span>
      );
    }

    return (
      <Button
        label="Train"
        aria_label={`Train ${skill.name}`}
        variant={ButtonVariant.SUCCESS}
        disabled={is_disabled}
        on_click={handleTrain}
      />
    );
  };

  return (
    <li className="flex items-center justify-between gap-3 py-3">
      <div className="min-w-0">
        <p className="font-semibold break-words text-gray-900 dark:text-gray-100">
          {skill.name}
        </p>
        <p className="text-xs text-gray-700 dark:text-gray-400">
          Level {skill.level} / {skill.max_level} ·{' '}
          {formatNumberWithCommas(skill.xp)} /{' '}
          {formatNumberWithCommas(skill.xp_max)} XP
        </p>
      </div>
      <div className="flex shrink-0 items-center gap-2">{renderAction()}</div>
    </li>
  );
};

export default SkillTrainingRow;
