import React, { ReactNode } from 'react';

import XpBar from '../../../../reusable-components/progress/xp-bar';
import { useCharacterSkills } from '../../../character-sheet/skills/api/hooks/use-character-skills';
import { useOpenCharacterSkillDetail } from '../../../character-sheet/skills/hooks/use-open-character-skill-detail';
import { useOpenSkillTraining } from '../../../character-sheet/skills/hooks/use-open-skill-training';
import { useSkillTrainingRestriction } from '../../../character-sheet/skills/hooks/use-skill-training-restriction';
import { formatXpShare } from '../../../character-sheet/skills/utils/format-xp-share';

import { useGameData } from 'game-data/hooks/use-game-data';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';

const changeSkillButtonStyles =
  'rounded text-sm font-semibold text-danube-700 underline hover:text-danube-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-danube-500 disabled:cursor-not-allowed disabled:opacity-50 dark:text-danube-300 dark:hover:text-danube-200 dark:focus-visible:ring-danube-300';

const TrainingSkillProgress = (): ReactNode => {
  const { gameData } = useGameData();
  const character = gameData?.character ?? null;
  const {
    training_skills: trainingSkills,
    replace_training_skills: replaceTrainingSkills,
  } = useCharacterSkills({
    character_id: character?.id ?? 0,
    user_id: character?.user_id ?? 0,
  });
  const { openCharacterSkillDetail } = useOpenCharacterSkillDetail();
  const { openSkillTraining } = useOpenSkillTraining();
  const { is_restricted: isRestricted } = useSkillTrainingRestriction();

  if (!character) {
    return null;
  }

  const trainingSkill = trainingSkills.find((skill) => skill.is_training);

  const handleOpenSkillTraining = (): void => {
    openSkillTraining(character.id);
  };

  const renderChangeButton = (label: string): ReactNode => (
    <button
      type="button"
      className={changeSkillButtonStyles}
      onClick={handleOpenSkillTraining}
      disabled={isRestricted}
    >
      {label}
    </button>
  );

  if (!trainingSkill) {
    return (
      <div className="flex flex-wrap items-center justify-between gap-2 text-sm text-gray-700 dark:text-gray-300">
        <span className="flex items-center gap-1">
          <i className="fas fa-crosshairs" aria-hidden="true" />
          No Skill is training.
        </span>
        {renderChangeButton('Choose a skill')}
      </div>
    );
  }

  const isMaxLevel = trainingSkill.level >= trainingSkill.max_level;

  return (
    <div className="flex flex-col gap-1">
      <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
        <span className="text-terracotta-700 dark:text-terracotta-300 flex items-center gap-1 font-semibold">
          <i className="fas fa-crosshairs" aria-hidden="true" />
          Training · {formatXpShare(trainingSkill.xp_towards)} of XP
        </span>
        {renderChangeButton('Change skill')}
      </div>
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
        on_label_click={() =>
          openCharacterSkillDetail(
            character.id,
            trainingSkill,
            replaceTrainingSkills,
            trainingSkill
          )
        }
      />
    </div>
  );
};

export default TrainingSkillProgress;
