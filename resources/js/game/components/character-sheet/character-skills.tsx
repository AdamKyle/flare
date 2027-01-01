import React, { ReactNode } from 'react';

import CharacterSkillDefinition from './skills/api/definitions/character-skill-definition';
import { useCharacterSkills } from './skills/api/hooks/use-character-skills';
import SkillRowList from './skills/components/skill-row-list';
import SkillRowListProps from './skills/components/types/skill-row-list-props';
import { useOpenCharacterSkillDetail } from './skills/hooks/use-open-character-skill-detail';
import { GuideTargets } from '../guide-quests/walkthrough/registry/guide-targets';

import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import PillTabs from 'ui/tabs/pill-tabs';
import { TabTupleFromProps } from 'ui/tabs/types/tab-item';

const CharacterSkills = (): ReactNode => {
  const { gameData } = useGameData();

  const characterId = gameData?.character?.id ?? 0;
  const userId = gameData?.character?.user_id ?? 0;

  const {
    training_skills: trainingSkills,
    crafting_skills: craftingSkills,
    loading,
    error,
    replace_training_skills: replaceTrainingSkills,
  } = useCharacterSkills({ character_id: characterId, user_id: userId });
  const { openCharacterSkillDetail } = useOpenCharacterSkillDetail();

  const handleOpenSkill = (skill: CharacterSkillDefinition) => {
    openCharacterSkillDetail(characterId, skill, replaceTrainingSkills);
  };

  const resolveNoKindLabel = (): null => null;

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error !== null) {
    return <Alert variant={AlertVariant.DANGER}>{error}</Alert>;
  }

  const tabs: Readonly<
    TabTupleFromProps<[SkillRowListProps, SkillRowListProps]>
  > = [
    {
      label: 'Training Skills',
      data_guide_target: GuideTargets.TRAINING_SKILLS_TAB,
      component: SkillRowList,
      props: {
        skills: trainingSkills,
        selected_skill_id: null,
        resolve_kind_label: resolveNoKindLabel,
        on_select_skill: handleOpenSkill,
        empty_state: (
          <p className="text-sm text-gray-700 dark:text-gray-300">
            You have no Training Skills.
          </p>
        ),
      },
    },
    {
      label: 'Crafting Skills',
      component: SkillRowList,
      props: {
        skills: craftingSkills,
        selected_skill_id: null,
        resolve_kind_label: resolveNoKindLabel,
        on_select_skill: handleOpenSkill,
        empty_state: (
          <p className="text-sm text-gray-700 dark:text-gray-300">
            You have no Crafting Skills.
          </p>
        ),
      },
    },
  ];

  return (
    <div data-guide-target={GuideTargets.SKILLS_OVERVIEW}>
      <PillTabs tabs={tabs} ariaLabel="Skill categories" />
    </div>
  );
};

export default CharacterSkills;
