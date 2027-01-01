import React, { ReactNode, useEffect, useRef, useState } from 'react';

import CharacterSkillDefinition from './skills/api/definitions/character-skill-definition';
import { useCharacterSkills } from './skills/api/hooks/use-character-skills';
import { useSkillTraining } from './skills/api/hooks/use-skill-training';
import CharacterSkillDetailBody from './skills/components/character-skill-detail-body';
import SkillListPanel from './skills/components/skill-list-panel';
import SkillTrainingBanner from './skills/components/skill-training-banner';
import SkillListPanelProps from './skills/components/types/skill-list-panel-props';
import { SkillListTab } from './skills/enums/skill-list-tab';
import { useOpenCharacterSkillDetail } from './skills/hooks/use-open-character-skill-detail';
import { useOpenSkillTraining } from './skills/hooks/use-open-skill-training';
import { useSkillTrainingRestriction } from './skills/hooks/use-skill-training-restriction';
import { filterSkillsByName } from './skills/utils/filter-skills-by-name';
import CharacterSkillsProps from './types/character-skills-props';
import { useMinWidthMediaQuery } from '../../../utils/hooks/use-min-width-media-query';
import { GuideTargets } from '../guide-quests/walkthrough/registry/guide-targets';

import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import PillTabs from 'ui/tabs/pill-tabs';
import { TabTupleFromProps } from 'ui/tabs/types/tab-item';

const LARGE_SCREEN_MIN_WIDTH = 1024;

const CharacterSkills = ({
  initial_skill_id: initialSkillId,
}: CharacterSkillsProps): ReactNode => {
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
  const { openSkillTraining } = useOpenSkillTraining();
  const { restriction_message: restrictionMessage } =
    useSkillTrainingRestriction();
  const { submitting: isStopping, cancel } = useSkillTraining(characterId);
  const isLargeScreen = useMinWidthMediaQuery(LARGE_SCREEN_MIN_WIDTH);
  const [trainingMessage, setTrainingMessage] = useState<string | null>(null);

  const [activeTab, setActiveTab] = useState<SkillListTab>(
    SkillListTab.TRAINING
  );
  const [searchText, setSearchText] = useState('');
  const [selectedSkillId, setSelectedSkillId] = useState<number | null>(
    initialSkillId
  );
  const hasOpenedInitialSkillRef = useRef(false);

  const allSkills = [...trainingSkills, ...craftingSkills];
  const trainingSkillIds = new Set(trainingSkills.map((skill) => skill.id));
  const skillsByTab: Record<SkillListTab, CharacterSkillDefinition[]> = {
    [SkillListTab.ALL]: allSkills,
    [SkillListTab.TRAINING]: trainingSkills,
    [SkillListTab.CRAFTING]: craftingSkills,
  };
  const visibleSkills = filterSkillsByName(skillsByTab[activeTab], searchText);
  const selectedSkill =
    visibleSkills.find((skill) => skill.id === selectedSkillId) ??
    visibleSkills[0] ??
    allSkills.find((skill) => skill.id === selectedSkillId) ??
    null;
  const paneSkillId = isLargeScreen ? (selectedSkill?.id ?? null) : null;
  const currentTrainingSkill =
    trainingSkills.find((skill) => skill.is_training) ?? null;

  const handleChangeSkill = (): void => {
    openSkillTraining(characterId);
  };

  const handleStopTraining = async (skill: CharacterSkillDefinition) => {
    const response = await cancel(skill.id);

    if (response === null) {
      return;
    }

    replaceTrainingSkills(response.skills.training_skills);
    setTrainingMessage(response.message);
  };

  const handleStopTrainingClick = (skill: CharacterSkillDefinition): void => {
    void handleStopTraining(skill);
  };

  const handleCloseTrainingMessage = (): void => {
    setTrainingMessage(null);
  };

  const handleSelectSkill = (skill: CharacterSkillDefinition): void => {
    if (isLargeScreen) {
      setSelectedSkillId(skill.id);

      return;
    }

    openCharacterSkillDetail(
      characterId,
      skill,
      replaceTrainingSkills,
      currentTrainingSkill,
      setTrainingMessage
    );
  };

  useEffect(() => {
    if (hasOpenedInitialSkillRef.current || loading || isLargeScreen) {
      return;
    }

    const initialSkill = trainingSkills.find(
      (skill) => skill.id === initialSkillId
    );

    if (!initialSkill) {
      return;
    }

    hasOpenedInitialSkillRef.current = true;
    openCharacterSkillDetail(
      characterId,
      initialSkill,
      replaceTrainingSkills,
      currentTrainingSkill,
      setTrainingMessage
    );
  }, [
    loading,
    isLargeScreen,
    trainingSkills,
    initialSkillId,
    characterId,
    currentTrainingSkill,
    openCharacterSkillDetail,
    replaceTrainingSkills,
  ]);

  const keepPaneSkill = (): void => {
    setSelectedSkillId(selectedSkill?.id ?? null);
  };

  const handleSearchChange = (value: string): void => {
    keepPaneSkill();
    setSearchText(value);
  };

  const handleClearSearch = (): void => {
    setSearchText('');
  };

  const handleTabChange = (index: number): void => {
    keepPaneSkill();
    setActiveTab(index);
  };

  const resolveAllTabKindLabel = (
    skill: CharacterSkillDefinition
  ): string | null => {
    const kindLabel = trainingSkillIds.has(skill.id) ? 'Training' : 'Crafting';

    if (skill.skill_type.includes(kindLabel)) {
      return null;
    }

    return kindLabel;
  };

  const resolveNoKindLabel = (): null => null;

  const buildPanelProps = (
    skills: CharacterSkillDefinition[],
    resolveKindLabel: SkillListPanelProps['resolve_kind_label']
  ): SkillListPanelProps => ({
    skills,
    search_text: searchText,
    selected_skill_id: paneSkillId,
    resolve_kind_label: resolveKindLabel,
    on_search_change: handleSearchChange,
    on_clear_search: handleClearSearch,
    on_select_skill: handleSelectSkill,
  });

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error !== null) {
    return <Alert variant={AlertVariant.DANGER}>{error}</Alert>;
  }

  const tabs: Readonly<
    TabTupleFromProps<
      [SkillListPanelProps, SkillListPanelProps, SkillListPanelProps]
    >
  > = [
    {
      label: 'All Skills',
      component: SkillListPanel,
      props: buildPanelProps(allSkills, resolveAllTabKindLabel),
    },
    {
      label: 'Training Skills',
      data_guide_target: GuideTargets.TRAINING_SKILLS_TAB,
      component: SkillListPanel,
      props: buildPanelProps(trainingSkills, resolveNoKindLabel),
    },
    {
      label: 'Crafting Skills',
      component: SkillListPanel,
      props: buildPanelProps(craftingSkills, resolveNoKindLabel),
    },
  ];

  const renderDetailPane = (): ReactNode => {
    if (paneSkillId === null) {
      return null;
    }

    return (
      <div className="relative lg:col-span-7">
        <CharacterSkillDetailBody
          key={paneSkillId}
          character_id={characterId}
          skill_id={paneSkillId}
          on_training_skills_changed={replaceTrainingSkills}
          on_training_result={setTrainingMessage}
          current_training_skill={currentTrainingSkill}
        />
      </div>
    );
  };

  const renderTrainingMessage = (): ReactNode => {
    if (trainingMessage === null) {
      return null;
    }

    return (
      <Alert
        variant={AlertVariant.SUCCESS}
        closable
        on_close={handleCloseTrainingMessage}
      >
        {trainingMessage}
      </Alert>
    );
  };

  return (
    <div
      className="grid grid-cols-1 gap-4 lg:grid-cols-12"
      data-guide-target={GuideTargets.SKILLS_OVERVIEW}
    >
      <div className="flex flex-col gap-4 lg:col-span-12">
        {renderTrainingMessage()}
        <SkillTrainingBanner
          training_skill={currentTrainingSkill}
          restriction_message={restrictionMessage}
          is_stopping={isStopping}
          on_change_skill={handleChangeSkill}
          on_stop_training={handleStopTrainingClick}
        />
      </div>
      <div className="min-w-0 lg:col-span-5">
        <PillTabs
          tabs={tabs}
          ariaLabel="Skill categories"
          initialIndex={SkillListTab.TRAINING}
          onActiveIndexChange={handleTabChange}
          additional_tab_css="w-full md:w-2/3 lg:w-full"
        />
      </div>
      {renderDetailPane()}
    </div>
  );
};

export default CharacterSkills;
