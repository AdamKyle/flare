import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import SkillDetailFacts from './skill-detail-facts';
import SkillItemsAffectingList from './skill-items-affecting-list';
import SkillTrainingForm from './skill-training-form';
import CharacterSkillDetailBodyProps from './types/character-skill-detail-body-props';
import { GuideWalkthroughEvent } from '../../../guide-quests/walkthrough/enums/guide-walkthrough-event';
import { useGuideWalkthroughEventEmitter } from '../../../guide-quests/walkthrough/hooks/use-guide-walkthrough-event-emitter';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { isGuideSkillTrainingStarted } from '../../../guide-quests/walkthrough/utils/is-guide-skill-training-started';
import InventoryItemDetailStack from '../../../side-peeks/character-inventory/inventory-item/inventory-item-detail-stack';
import QuestItemSlotDetailStack from '../../../side-peeks/character-inventory/inventory-item/quest-item-slot-detail-stack';
import SkillItemContributionDefinition from '../api/definitions/skill-item-contribution-definition';
import SkillTrainingResponseDefinition from '../api/definitions/skill-training-response-definition';
import { useSkillDetail } from '../api/hooks/use-skill-detail';
import { useSkillTraining } from '../api/hooks/use-skill-training';
import { SkillBonusItemSource } from '../enums/skill-bonus-item-source';

import { useGameData } from 'game-data/hooks/use-game-data';

import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import Separator from 'ui/separator/separator';

const CharacterSkillDetailBody = ({
  character_id: characterId,
  skill_id: skillId,
  on_training_skills_changed: onTrainingSkillsChanged,
  on_training_result: onTrainingResult,
  current_training_skill: currentTrainingSkill,
}: CharacterSkillDetailBodyProps): ReactNode => {
  const guideWalkthroughEventEmitter = useGuideWalkthroughEventEmitter();
  const { gameData } = useGameData();
  const userId = gameData?.character?.user_id ?? 0;
  const { skill, loading, error, refetch } = useSkillDetail(
    characterId,
    skillId,
    userId
  );
  const {
    submitting,
    error: trainingError,
    train,
    cancel,
  } = useSkillTraining(characterId);

  const [trainingMessage, setTrainingMessage] = useState<string | null>(null);
  const [selectedItem, setSelectedItem] =
    useState<SkillItemContributionDefinition | null>(null);

  const applyTrainingResponse = (
    response: SkillTrainingResponseDefinition | null
  ) => {
    if (response === null) {
      return;
    }

    setTrainingMessage(response.message);
    onTrainingSkillsChanged(response.skills.training_skills);
    onTrainingResult?.(response.message);
    refetch();
  };

  const handleTrain = async (xpPercentage: number) => {
    setTrainingMessage(null);
    const response = await train(skillId, xpPercentage);

    if (
      response &&
      isGuideSkillTrainingStarted(response.skills.training_skills)
    ) {
      guideWalkthroughEventEmitter.emit(
        GuideWalkthroughEvent.SKILL_TRAINING_STARTED,
        undefined
      );
    }

    applyTrainingResponse(response);
  };

  const handleCancel = async () => {
    setTrainingMessage(null);

    applyTrainingResponse(await cancel(skillId));
  };

  const handleCloseItem = () => {
    setSelectedItem(null);
  };

  const handleTrainClick = (xpPercentage: number) => {
    void handleTrain(xpPercentage);
  };

  const handleCancelClick = () => {
    void handleCancel();
  };

  const renderTraining = (): ReactNode => {
    if (skill === null || !skill.can_train || skill.is_locked) {
      return null;
    }

    return (
      <>
        <Separator />
        <SkillTrainingForm
          skill={skill}
          submitting={submitting}
          error={trainingError}
          success_message={trainingMessage}
          on_train={handleTrainClick}
          on_cancel={handleCancelClick}
          current_training_skill={currentTrainingSkill}
        />
      </>
    );
  };

  const renderSelectedItem = (): ReactNode => {
    if (selectedItem === null) {
      return null;
    }

    if (selectedItem.source === SkillBonusItemSource.QUEST) {
      return (
        <QuestItemSlotDetailStack
          character_id={characterId}
          slot_id={selectedItem.slot_id}
          aria_label={selectedItem.name}
          on_close={handleCloseItem}
          data_guide_target={GuideTargets.SKILL_QUEST_ITEM_DETAILS}
          close_button_data_guide_target={GuideTargets.SKILL_QUEST_ITEM_CLOSE}
        />
      );
    }

    return (
      <InventoryItemDetailStack
        slot_id={selectedItem.slot_id}
        character_id={characterId}
        aria_label={selectedItem.name}
        on_close={handleCloseItem}
        on_action={handleCloseItem}
        show_actions={false}
      />
    );
  };

  if (loading && skill === null) {
    return (
      <div className="px-4">
        <InfiniteLoader />
      </div>
    );
  }

  if (error !== null || skill === null) {
    return (
      <div className="px-4">
        <ApiErrorAlert apiError={error ?? 'Unable to load this Skill.'} />
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-4 px-4">
      <SkillDetailFacts skill={skill} />
      {renderTraining()}
      <Separator />
      <SkillItemsAffectingList
        skill_id={skill.id}
        items={skill.items_affecting_skill}
        on_open_item={setSelectedItem}
      />
      {renderSelectedItem()}
    </div>
  );
};

export default CharacterSkillDetailBody;
