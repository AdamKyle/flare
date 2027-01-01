import React, { ReactNode, useId, useState } from 'react';

import SkillTrainingFormProps from './types/skill-training-form-props';
import { GuideWalkthroughInteractionSignal } from '../../../guide-quests/walkthrough/enums/guide-walkthrough-interaction-signal';
import { useGuideWalkthrough } from '../../../guide-quests/walkthrough/hooks/use-guide-walkthrough';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { skillXpSacrificeOptions } from '../constants/skill-xp-sacrifice-options';
import { useSkillTrainingRestriction } from '../hooks/use-skill-training-restriction';
import { formatSkillPercentage } from '../utils/format-skill-percentage';
import { formatXpShare } from '../utils/format-xp-share';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

const SkillTrainingForm = ({
  skill,
  submitting,
  error,
  success_message: successMessage,
  on_train: onTrain,
  on_cancel: onCancel,
  current_training_skill: currentTrainingSkill,
}: SkillTrainingFormProps): ReactNode => {
  const { completeTargetInteraction } = useGuideWalkthrough();
  const [xpPercentage, setXpPercentage] = useState<number | null>(null);

  const labelId = useId();
  const helpId = useId();

  const {
    is_restricted: isRestricted,
    restriction_message: restrictionMessage,
  } = useSkillTrainingRestriction();
  const otherTrainingSkill =
    currentTrainingSkill !== null && currentTrainingSkill.id !== skill.id
      ? currentTrainingSkill
      : null;
  const trainButtonLabel =
    otherTrainingSkill === null ? 'Train Skill' : `Switch to ${skill.name}`;

  const handleSelect = (item: DropdownItem) => {
    const selectedPercentage = Number(item.value);
    setXpPercentage(selectedPercentage);

    if (Math.abs(selectedPercentage - 0.1) < Number.EPSILON) {
      completeTargetInteraction(
        GuideTargets.SKILL_TRAINING_PERCENTAGE,
        GuideWalkthroughInteractionSignal.SELECTED
      );
    }
  };

  const handleTrain = () => {
    if (xpPercentage === null) {
      return;
    }

    onTrain(xpPercentage);
  };

  const renderFeedback = (): ReactNode => {
    if (error !== null) {
      return <Alert variant={AlertVariant.DANGER}>{error}</Alert>;
    }

    if (successMessage !== null) {
      return <Alert variant={AlertVariant.SUCCESS}>{successMessage}</Alert>;
    }

    return null;
  };

  const renderRestriction = (): ReactNode => {
    if (restrictionMessage === null) {
      return null;
    }

    return <Alert variant={AlertVariant.WARNING}>{restrictionMessage}</Alert>;
  };

  const renderSwitchWarning = (): ReactNode => {
    if (otherTrainingSkill === null) {
      return null;
    }

    return (
      <Alert variant={AlertVariant.WARNING}>
        You are training {otherTrainingSkill.name} (
        {formatXpShare(otherTrainingSkill.xp_towards)}). Training {skill.name}{' '}
        stops {otherTrainingSkill.name}. {otherTrainingSkill.name} keeps its{' '}
        {otherTrainingSkill.xp} / {otherTrainingSkill.xp_max} XP.
      </Alert>
    );
  };

  const renderTrainingControls = (): ReactNode => {
    if (skill.is_training) {
      return (
        <div className="flex flex-col gap-3">
          <p className="text-sm text-gray-700 dark:text-gray-300">
            You are sacrificing {formatSkillPercentage(skill.xp_towards)} of the
            XP you earn to train this Skill.
          </p>
          {renderRestriction()}
          <Button
            label="Cancel Training"
            variant={ButtonVariant.DANGER}
            additional_css="w-full"
            disabled={submitting || isRestricted}
            on_click={onCancel}
          />
        </div>
      );
    }

    return (
      <div
        className="flex flex-col gap-3"
        data-guide-target={GuideTargets.SKILL_TRAINING_SECTION}
      >
        {renderRestriction()}
        {renderSwitchWarning()}
        <label
          id={labelId}
          className="text-sm font-medium text-gray-800 dark:text-gray-200"
        >
          How much XP do you want to sacrifice?
        </label>
        <Dropdown
          aria_labelled_by={labelId}
          aria_described_by={helpId}
          items={skillXpSacrificeOptions}
          on_select={handleSelect}
          selection_placeholder="Select an XP percentage"
          disabled={submitting || isRestricted}
          data_guide_target={GuideTargets.SKILL_TRAINING_PERCENTAGE}
          data_guide_target_complete={
            xpPercentage !== null &&
            Math.abs(xpPercentage - 0.1) < Number.EPSILON
          }
        />
        <p
          id={helpId}
          className="text-xs text-gray-700 dark:text-gray-400"
          data-guide-target={GuideTargets.SKILL_XP_SACRIFICE_HELP}
        >
          This percentage of the XP you earn goes to this Skill instead of your
          Character. Only one Skill can be trained at a time.
        </p>
        <Button
          label={trainButtonLabel}
          variant={ButtonVariant.SUCCESS}
          additional_css="w-full"
          disabled={submitting || isRestricted || xpPercentage === null}
          on_click={handleTrain}
          data_guide_target={GuideTargets.SKILL_TRAINING_SUBMIT}
        />
      </div>
    );
  };

  return (
    <section aria-label="Skill training" className="flex flex-col gap-3">
      <h3 className="font-semibold text-gray-900 dark:text-gray-100">
        Training
      </h3>
      {renderFeedback()}
      {renderTrainingControls()}
    </section>
  );
};

export default SkillTrainingForm;
