import React, { ReactNode, useId } from 'react';

import SkillRowProps from './types/skill-row-props';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { skillRowStyles } from '../styles/skill-row-styles';
import { formatXpShare } from '../utils/format-xp-share';

import { ProgressBarSize } from 'ui/progress/enums/progress-bar-size';
import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';
import ProgressBar from 'ui/progress/progress-bar';

const SkillRow = ({
  skill,
  is_selected: isSelected,
  kind_label: kindLabel,
  on_select: onSelect,
}: SkillRowProps): ReactNode => {
  const xpLabelId = useId();

  const isMaxLevel = skill.level >= skill.max_level;
  const typeLine = kindLabel
    ? `${kindLabel} · ${skill.skill_type}`
    : skill.skill_type;
  const xpVariant = skill.is_training
    ? ProgressBarVariant.TERRACOTTA
    : ProgressBarVariant.XP;

  const handleSelect = (): void => {
    onSelect(skill);
  };

  const renderState = (): ReactNode => {
    if (skill.is_locked) {
      return (
        <span className="text-mango-tango-700 dark:text-mango-tango-300 flex items-center gap-1 text-xs font-medium">
          <i className="fas fa-lock" aria-hidden="true" />
          Locked
        </span>
      );
    }

    if (skill.is_training) {
      return (
        <span className="text-terracotta-700 dark:text-terracotta-300 flex items-center gap-1 text-sm font-semibold">
          <i className="fas fa-crosshairs" aria-hidden="true" />
          Training · {formatXpShare(skill.xp_towards)} of XP
        </span>
      );
    }

    return null;
  };

  const renderSelectedMarker = (): ReactNode => {
    if (!isSelected) {
      return null;
    }

    return (
      <i
        className="fas fa-angle-double-right text-danube-700 dark:text-danube-300"
        aria-hidden="true"
      />
    );
  };

  const renderXp = (): ReactNode => {
    if (isMaxLevel) {
      return (
        <span className="flex items-center gap-1 text-sm text-emerald-700 dark:text-emerald-400">
          <i className="fas fa-crown" aria-hidden="true" />
          Max level reached
        </span>
      );
    }

    return (
      <ProgressBar
        label="Skill XP"
        aria_labelledby={xpLabelId}
        value={skill.xp}
        max={skill.xp_max}
        value_label={`${skill.xp} / ${skill.xp_max}`}
        variant={xpVariant}
        size={ProgressBarSize.THIN}
      />
    );
  };

  return (
    <button
      type="button"
      className={skillRowStyles(isSelected)}
      onClick={handleSelect}
      aria-current={isSelected ? 'true' : undefined}
      data-guide-target={
        skill.name === 'Accuracy' ? GuideTargets.ACCURACY_SKILL : undefined
      }
    >
      <span className="flex w-full items-center justify-between gap-2">
        <span className="flex items-center gap-2 font-semibold">
          {renderSelectedMarker()}
          {skill.name}
        </span>
        <span className="text-sm text-gray-700 dark:text-gray-300">
          Lv. {skill.level} / {skill.max_level}
        </span>
      </span>
      <span className="flex flex-wrap items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
        {typeLine}
        {renderState()}
      </span>
      {renderXp()}
    </button>
  );
};

export default SkillRow;
