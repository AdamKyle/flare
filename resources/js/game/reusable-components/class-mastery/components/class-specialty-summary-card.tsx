import clsx from 'clsx';
import React, { ReactNode } from 'react';

import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import ClassSpecialtySummaryCardProps from '../types/class-specialty-summary-card-props';
import { resolveClassRankCardVariant } from '../utils/resolve-class-rank-card-variant';

import { ProgressBarSize } from 'ui/progress/enums/progress-bar-size';
import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';
import ProgressBar from 'ui/progress/progress-bar';

const ClassSpecialtySummaryCard = ({
  class_mastery: classMastery,
  progress,
  progress_variant: progressVariant = ProgressBarVariant.ARTIC,
  on_click: onClick,
  status_text: statusText,
}: ClassSpecialtySummaryCardProps): ReactNode => {
  const cardVariant = resolveClassRankCardVariant(progressVariant);
  const mutedTextStyles = secondaryTextVariantStyles(cardVariant);

  const ariaLabel = onClick
    ? `View ${classMastery.name} Specialty`
    : classMastery.name;
  const masteryTypeLabel =
    classMastery.type === 'attack' ? 'Attack' : 'Passive';

  const handleViewSpecialty = onClick
    ? () => onClick(classMastery.id)
    : undefined;

  const renderStatusBadge = (): ReactNode => {
    if (!statusText) {
      return null;
    }

    return (
      <span className="bg-danube-200 text-danube-900 dark:bg-danube-200 dark:text-danube-900 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap">
        {statusText}
      </span>
    );
  };

  const renderSpecialtyDamage = (): ReactNode => {
    if (!progress || progress.specialty_damage <= 0) {
      return null;
    }

    return (
      <span className="text-wisp-pink-800 dark:text-wisp-pink-800 text-xs">
        Specialty Damage: {progress.specialty_damage}
      </span>
    );
  };

  const renderProgress = (): ReactNode => {
    if (!progress) {
      return null;
    }

    return (
      <div className="mt-1 flex flex-col gap-1">
        <ProgressBar
          value={progress.current_xp}
          max={progress.required_xp}
          size={ProgressBarSize.THIN}
          label={`Specialty Level ${progress.level}`}
          value_label={`${progress.current_xp} / ${progress.required_xp} XP`}
          variant={progressVariant}
        />
        {renderSpecialtyDamage()}
      </div>
    );
  };

  return (
    <VariantCard
      variant={cardVariant}
      aria_label={ariaLabel}
      on_click={handleViewSpecialty}
    >
      <div className="flex min-w-0 flex-1 flex-col">
        <div className="flex items-start justify-between gap-2">
          <span className="font-semibold">{classMastery.name}</span>
          {renderStatusBadge()}
        </div>
        <span className={clsx('text-xs', mutedTextStyles)}>
          {masteryTypeLabel} · Requires Class Level{' '}
          {classMastery.requires_class_rank_level}
        </span>
        {renderProgress()}
      </div>
    </VariantCard>
  );
};

export default ClassSpecialtySummaryCard;
