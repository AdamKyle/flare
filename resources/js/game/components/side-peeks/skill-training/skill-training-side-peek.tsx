import React, { ReactNode, useEffect, useId, useRef, useState } from 'react';

import SkillTrainingRow from './components/skill-training-row';
import SkillTrainingSidePeekProps from './types/skill-training-side-peek-props';
import CharacterSkillDefinition from '../../character-sheet/skills/api/definitions/character-skill-definition';
import SkillTrainingResponseDefinition from '../../character-sheet/skills/api/definitions/skill-training-response-definition';
import { useCharacterSkills } from '../../character-sheet/skills/api/hooks/use-character-skills';
import { useSkillTraining } from '../../character-sheet/skills/api/hooks/use-skill-training';
import { skillXpSacrificeOptions } from '../../character-sheet/skills/constants/skill-xp-sacrifice-options';
import { useSkillTrainingRestriction } from '../../character-sheet/skills/hooks/use-skill-training-restriction';
import { formatXpShare } from '../../character-sheet/skills/utils/format-xp-share';

import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const DEFAULT_XP_SHARE = 0.1;

const SkillTrainingSidePeek = ({
  character_id: characterId,
}: SkillTrainingSidePeekProps): ReactNode => {
  const { gameData } = useGameData();
  const userId = gameData?.character?.user_id ?? 0;

  const {
    training_skills: trainingSkills,
    loading,
    error: skillsError,
    replace_training_skills: replaceTrainingSkills,
  } = useCharacterSkills({ character_id: characterId, user_id: userId });
  const {
    submitting,
    error: trainingError,
    train,
    cancel,
  } = useSkillTraining(characterId);
  const {
    is_restricted: isRestricted,
    restriction_message: restrictionMessage,
  } = useSkillTrainingRestriction();

  const [selectedXpShare, setSelectedXpShare] = useState<number | null>(null);
  const [successMessage, setSuccessMessage] = useState<string | null>(null);
  const successRef = useRef<HTMLDivElement>(null);
  const labelId = useId();

  const currentSkill =
    trainingSkills.find((skill) => skill.is_training) ?? null;
  const xpShare =
    selectedXpShare ?? currentSkill?.xp_towards ?? DEFAULT_XP_SHARE;
  const preSelectedXpShare =
    skillXpSacrificeOptions.find(
      (option) => Math.abs(Number(option.value) - xpShare) < Number.EPSILON
    ) ?? skillXpSacrificeOptions[0];
  const areControlsDisabled = isRestricted || submitting;

  useEffect(() => {
    if (successMessage === null) {
      return;
    }

    successRef.current?.focus();
  }, [successMessage]);

  const applyTrainingResponse = (
    response: SkillTrainingResponseDefinition | null
  ): void => {
    if (response === null) {
      return;
    }

    replaceTrainingSkills(response.skills.training_skills);
    setSuccessMessage(response.message);
  };

  const handleSelectXpShare = (item: DropdownItem): void => {
    setSelectedXpShare(Number(item.value));
  };

  const handleTrain = async (skill: CharacterSkillDefinition) => {
    setSuccessMessage(null);
    applyTrainingResponse(await train(skill.id, xpShare));
  };

  const handleStop = async (skill: CharacterSkillDefinition) => {
    setSuccessMessage(null);
    applyTrainingResponse(await cancel(skill.id));
  };

  const handleTrainClick = (skill: CharacterSkillDefinition): void => {
    void handleTrain(skill);
  };

  const handleStopClick = (skill: CharacterSkillDefinition): void => {
    void handleStop(skill);
  };

  const handleCloseSuccess = (): void => {
    setSuccessMessage(null);
  };

  const renderSuccess = (): ReactNode => {
    if (successMessage === null) {
      return null;
    }

    return (
      <div ref={successRef} tabIndex={-1} className="focus:outline-none">
        <Alert
          variant={AlertVariant.SUCCESS}
          closable
          on_close={handleCloseSuccess}
        >
          {successMessage}
        </Alert>
      </div>
    );
  };

  const renderRestriction = (): ReactNode => {
    if (restrictionMessage === null) {
      return null;
    }

    return <Alert variant={AlertVariant.WARNING}>{restrictionMessage}</Alert>;
  };

  const renderTrainingError = (): ReactNode => {
    if (trainingError === null) {
      return null;
    }

    return <Alert variant={AlertVariant.DANGER}>{trainingError}</Alert>;
  };

  const renderStatus = (): ReactNode => {
    if (currentSkill === null) {
      return (
        <p className="text-sm text-gray-700 dark:text-gray-300">
          No Skill is training. Pick an XP percentage, then press Train.
        </p>
      );
    }

    return (
      <p className="text-sm text-gray-700 dark:text-gray-300">
        You are training{' '}
        <strong className="text-gray-900 dark:text-gray-100">
          {currentSkill.name}
        </strong>{' '}
        with {formatXpShare(currentSkill.xp_towards)} of your XP. Train another
        Skill to switch; {currentSkill.name} keeps its XP.
      </p>
    );
  };

  const renderRow = (skill: CharacterSkillDefinition): ReactNode => (
    <SkillTrainingRow
      key={skill.id}
      skill={skill}
      is_disabled={areControlsDisabled}
      on_train={handleTrainClick}
      on_stop={handleStopClick}
    />
  );

  if (loading) {
    return (
      <div className="px-4">
        <InfiniteLoader />
      </div>
    );
  }

  if (skillsError !== null) {
    return (
      <div className="px-4">
        <Alert variant={AlertVariant.DANGER}>{skillsError}</Alert>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-4 px-4">
      <div aria-live="polite">{renderSuccess()}</div>
      {renderRestriction()}
      {renderTrainingError()}
      {renderStatus()}
      <div className="flex flex-col gap-2">
        <label
          id={labelId}
          className="text-sm font-medium text-gray-800 dark:text-gray-200"
        >
          How much XP do you want to sacrifice?
        </label>
        <Dropdown
          aria_labelled_by={labelId}
          items={skillXpSacrificeOptions}
          on_select={handleSelectXpShare}
          pre_selected_item={preSelectedXpShare}
          disabled={areControlsDisabled}
        />
      </div>
      <h3 className="font-semibold text-gray-900 dark:text-gray-100">
        Training Skills
      </h3>
      <ul
        aria-label="Training Skills"
        className="flex flex-col divide-y divide-gray-200 dark:divide-gray-700"
      >
        {trainingSkills.map(renderRow)}
      </ul>
    </div>
  );
};

export default SkillTrainingSidePeek;
