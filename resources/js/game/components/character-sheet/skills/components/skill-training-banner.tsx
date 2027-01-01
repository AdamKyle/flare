import React, { ReactNode } from 'react';

import SkillTrainingBannerProps from './types/skill-training-banner-props';
import XpBar from '../../../../reusable-components/progress/xp-bar';
import { formatXpShare } from '../utils/format-xp-share';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';

const SkillTrainingBanner = ({
  training_skill: trainingSkill,
  restriction_message: restrictionMessage,
  is_stopping: isStopping,
  on_change_skill: onChangeSkill,
  on_stop_training: onStopTraining,
}: SkillTrainingBannerProps): ReactNode => {
  const isRestricted = restrictionMessage !== null;

  const renderRestriction = (): ReactNode => {
    if (restrictionMessage === null) {
      return null;
    }

    return <p className="mt-3 text-sm">{restrictionMessage}</p>;
  };

  if (trainingSkill === null) {
    return (
      <Alert variant={AlertVariant.WARNING}>
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <p className="flex items-center gap-2">
            <i className="fas fa-crosshairs" aria-hidden="true" />
            No Skill is training. Pick one to put part of your XP into it.
          </p>
          <Button
            label="Choose a skill"
            variant={ButtonVariant.PRIMARY}
            on_click={onChangeSkill}
            disabled={isRestricted}
            additional_css="w-full shrink-0 sm:w-auto"
          />
        </div>
        {renderRestriction()}
      </Alert>
    );
  }

  const handleStop = (): void => {
    onStopTraining(trainingSkill);
  };

  const isMaxLevel = trainingSkill.level >= trainingSkill.max_level;
  const xpShare = formatXpShare(trainingSkill.xp_towards);

  return (
    <section
      aria-label="Skill training"
      className="border-danube-400 bg-danube-100 dark:border-danube-500 dark:bg-danube-700 w-full border-l-4 p-4 font-medium text-gray-900 dark:text-gray-100"
    >
      <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:gap-6">
        <div className="flex min-w-0 flex-1 flex-col gap-2">
          <h3 className="flex items-center gap-2 text-base font-semibold">
            <i className="fas fa-crosshairs" aria-hidden="true" />
            Training: {trainingSkill.name}
          </h3>
          <p className="text-sm">
            {xpShare} of the XP you earn goes to {trainingSkill.name} instead of
            your Character.
          </p>
          <XpBar
            current_xp={trainingSkill.xp}
            max_xp={Math.max(trainingSkill.xp_max, 1)}
            label={`${trainingSkill.name} (Lv. ${trainingSkill.level})`}
            variant={ProgressBarVariant.TERRACOTTA}
            value_label={
              isMaxLevel
                ? 'Max'
                : `${formatNumberWithCommas(trainingSkill.xp)} / ${formatNumberWithCommas(trainingSkill.xp_max)} XP`
            }
            aria_label={`${trainingSkill.name} level ${trainingSkill.level} Skill XP progress`}
          />
        </div>
        <div className="flex flex-col gap-2 sm:flex-row lg:flex-col xl:flex-row">
          <Button
            label="Change skill"
            variant={ButtonVariant.PRIMARY}
            on_click={onChangeSkill}
            disabled={isRestricted}
            additional_css="w-full sm:w-auto"
          />
          <Button
            label="Stop training"
            variant={ButtonVariant.DANGER}
            on_click={handleStop}
            disabled={isRestricted || isStopping}
            additional_css="w-full sm:w-auto"
          />
        </div>
      </div>
      {renderRestriction()}
    </section>
  );
};

export default SkillTrainingBanner;
