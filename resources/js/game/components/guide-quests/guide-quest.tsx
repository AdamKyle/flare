import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useEffect, useState } from 'react';
import ReactMarkdown from 'react-markdown';

import GuideQuestDefinition, {
  GuideQuestContentBlockDefinition,
} from './api/definitions/guide-quest-definition';
import GuideQuestHandInAlert from './components/guide-quest-hand-in-alert';
import GuideQuestRequirements from './components/guide-quest-requirements';
import GuideQuestRequirementsProgress from './components/guide-quest-requirements-progress';
import GuideQuestRewards from './components/guide-quest-rewards';
import GuideQuestSelector from './components/guide-quest-selector';
import { GuideQuestRequirementTone } from './enums/guide-quest-requirement-tone';
import { GuideQuestWalkthroughStatus } from './enums/guide-quest-walkthrough-status';
import { useGuideQuestData } from './hooks/use-guide-quest-data';
import GuideQuestProps from './types/guide-quest-props';
import { buildGuideQuestRequirementRows } from './utils/build-guide-quest-requirement-rows';
import { formatGuideQuestRewardText } from './utils/format-guide-quest-reward-text';
import { useGuideWalkthrough } from './walkthrough/hooks/use-guide-walkthrough';

import ActionBox from 'ui/action-boxes/action-box-base';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';
import Card from 'ui/cards/card';
import ContainerWithTitle from 'ui/container/container-with-title';
import EmptyState from 'ui/empty-state/empty-state';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import Separator from 'ui/separator/separator';

const GUIDE_TEXT_PROSE_CLASS_NAME =
  'prose dark:prose-invert max-w-none break-words';

const GUIDE_INSTRUCTIONS_PROSE_CLASS_NAME =
  'prose dark:prose-invert max-w-none break-words dark:prose-p:text-gray-100 dark:prose-li:text-gray-100 dark:prose-strong:text-gray-100';

const GuideQuest = ({ on_close }: GuideQuestProps) => {
  const {
    data,
    error,
    loading,
    handing_in,
    hand_in_result,
    handInGuideQuest,
    clearHandInResult,
  } = useGuideQuestData();
  const walkthrough = useGuideWalkthrough();
  const [selectedQuestId, setSelectedQuestId] = useState<number | null>(null);
  const selectedQuest =
    data?.quests.find((quest) => quest.id === selectedQuestId) ??
    data?.quests[0] ??
    null;
  const showMeLabel = walkthrough.loading ? 'Loading guide…' : 'Show me';
  const handInLabel = handing_in ? 'Handing in…' : 'Hand In';

  const { clearWalkthroughError } = walkthrough;

  useEffect(() => clearHandInResult, [clearHandInResult]);

  useEffect(() => {
    clearWalkthroughError();
  }, [clearWalkthroughError]);

  const handleStartWalkthrough = async (startOver: boolean): Promise<void> => {
    if (!selectedQuest) {
      return;
    }

    const started = await walkthrough.startWalkthrough(
      selectedQuest.id,
      startOver
    );

    if (started) {
      on_close();
    }
  };

  const handleHandIn = (guideQuestId: number): void => {
    clearWalkthroughError();
    void handInGuideQuest(guideQuestId);
  };

  const renderSection = (id: string, title: string, content: ReactNode) => (
    <section aria-labelledby={id}>
      <h4
        id={id}
        className="text-marigold-700 dark:text-marigold-500 mb-2 text-base font-semibold"
      >
        {title}
      </h4>
      {content}
    </section>
  );

  const renderBlockImage = (imageUrl: string | null) => {
    if (!imageUrl) {
      return null;
    }

    return (
      <img
        src={imageUrl}
        alt=""
        className="max-h-72 max-w-full rounded-sm object-contain"
      />
    );
  };

  const renderBlock = (block: GuideQuestContentBlockDefinition) => (
    <div key={block.id} className="space-y-3">
      <ReactMarkdown>{block.content}</ReactMarkdown>
      {renderBlockImage(block.image_url)}
    </div>
  );

  const renderBlocks = (blocks: GuideQuestDefinition['intro_text']) => {
    if (!blocks || blocks.length === 0) {
      return null;
    }

    return blocks.map(renderBlock);
  };

  const renderInformation = (instructions: string | null) => {
    if (!instructions) {
      return null;
    }

    return (
      <>
        <Separator additional_css="my-1" />

        {renderSection(
          'guide-quest-information',
          'Information',
          <div className={GUIDE_TEXT_PROSE_CLASS_NAME}>
            <ReactMarkdown>{instructions}</ReactMarkdown>
          </div>
        )}
      </>
    );
  };

  const renderShowMeButton = (quest: GuideQuestDefinition) => {
    if (!quest.has_walkthrough) {
      return null;
    }

    return (
      <Button
        label={showMeLabel}
        aria_busy={walkthrough.loading}
        disabled={walkthrough.loading}
        on_click={() => void handleStartWalkthrough(false)}
        variant={ButtonVariant.PRIMARY}
      />
    );
  };

  const renderStartOverButton = (quest: GuideQuestDefinition) => {
    const isInProgress =
      quest.walkthrough_status === GuideQuestWalkthroughStatus.IN_PROGRESS;

    if (!quest.has_walkthrough || !isInProgress) {
      return null;
    }

    return (
      <LinkButton
        label="Start over"
        aria_label="Start Show me over from the first step"
        disabled={walkthrough.loading}
        on_click={() => void handleStartWalkthrough(true)}
        variant={ButtonVariant.PRIMARY}
        additional_css="self-center"
      />
    );
  };

  const renderHandInButton = (
    quest: GuideQuestDefinition,
    canHandIn: boolean
  ) => (
    <Button
      label={handInLabel}
      aria_busy={handing_in}
      disabled={!canHandIn || handing_in}
      on_click={() => handleHandIn(quest.id)}
      variant={ButtonVariant.SUCCESS}
    />
  );

  const renderActions = (quest: GuideQuestDefinition, canHandIn: boolean) => {
    if (canHandIn) {
      return (
        <div className="flex flex-col gap-3 sm:flex-row">
          {renderHandInButton(quest, canHandIn)}
          {renderShowMeButton(quest)}
          {renderStartOverButton(quest)}
        </div>
      );
    }

    return (
      <div className="flex flex-col gap-3 sm:flex-row">
        {renderShowMeButton(quest)}
        {renderHandInButton(quest, canHandIn)}
        {renderStartOverButton(quest)}
      </div>
    );
  };

  const renderReadyMessage = (
    quest: GuideQuestDefinition,
    canHandIn: boolean
  ) => {
    if (!canHandIn) {
      return null;
    }

    const rewardText = formatGuideQuestRewardText(quest);
    const readyText =
      rewardText === ''
        ? 'All requirements done. Hand it in now.'
        : `All requirements done. Hand it in to collect ${rewardText}.`;

    return (
      <p className="mb-3 flex items-start gap-2 font-semibold">
        <i className="fas fa-check-circle mt-1" aria-hidden="true" />
        <span>{readyText}</span>
      </p>
    );
  };

  const renderInstructionsBox = (
    quest: GuideQuestDefinition,
    canHandIn: boolean
  ) => {
    const variant = canHandIn
      ? ActionBoxVariant.SUCCESS
      : ActionBoxVariant.PRIMARY;

    return (
      <section aria-labelledby="guide-quest-instructions">
        <ActionBox
          variant={variant}
          actions={
            <>
              {renderReadyMessage(quest, canHandIn)}
              {renderActions(quest, canHandIn)}
            </>
          }
        >
          <h4
            id="guide-quest-instructions"
            className="mb-2 text-base font-semibold"
          >
            Instructions
          </h4>
          <div className={GUIDE_INSTRUCTIONS_PROSE_CLASS_NAME}>
            <div className="md:hidden">
              {renderBlocks(quest.mobile_instructions)}
            </div>
            <div className="hidden md:block">
              {renderBlocks(quest.desktop_instructions)}
            </div>
          </div>
        </ActionBox>
      </section>
    );
  };

  const renderQuest = (quest: GuideQuestDefinition) => {
    const handIn = data?.can_hand_in.find(
      (entry) => entry.quest_id === quest.id
    );
    const completed = data?.completed_requirements.find(
      (entry) => entry.quest_id === quest.id
    );
    const requirementRows = buildGuideQuestRequirementRows(
      quest,
      completed?.completed_requirements ?? [],
      completed?.required_batch_crafted_item_requirements ?? []
    );
    const canHandIn = handIn?.can_hand_in ?? false;

    return (
      <>
        <section aria-labelledby="guide-quest-story">
          <h3 className="text-glacier-900 dark:text-glacier-100 mb-2 text-xl font-semibold">
            {quest.name}
          </h3>
          <h4 id="guide-quest-story" className="sr-only">
            Story
          </h4>
          <div className={GUIDE_TEXT_PROSE_CLASS_NAME}>
            {renderBlocks(quest.intro_text)}
          </div>
        </section>

        {renderInstructionsBox(quest, canHandIn)}

        <div className="grid grid-cols-1 gap-x-8 gap-y-5 md:grid-cols-2">
          {renderSection(
            'guide-quest-requirements',
            'Requirements',
            <>
              <GuideQuestRequirementsProgress
                rows={requirementRows}
                label_id="guide-quest-screen-requirements-progress"
              />
              <GuideQuestRequirements
                rows={requirementRows}
                tone={GuideQuestRequirementTone.DEFAULT}
              />
            </>
          )}
          {renderSection(
            'guide-quest-rewards',
            'Rewards',
            <GuideQuestRewards quest={quest} />
          )}
        </div>

        {renderInformation(quest.instructions)}
      </>
    );
  };

  const renderWalkthroughError = () => {
    if (!walkthrough.error) {
      return null;
    }

    return <ApiErrorAlert apiError={walkthrough.error} />;
  };

  const renderContent = () => {
    if (loading) {
      return <InfiniteLoader />;
    }

    if (error) {
      return <ApiErrorAlert apiError={error} />;
    }

    if (!data || !selectedQuest) {
      return (
        <>
          <GuideQuestHandInAlert
            result={hand_in_result}
            on_close={clearHandInResult}
          />
          <EmptyState
            icon_class="ra ra-scroll-unfurled"
            title="You're all caught up"
            text="You have no available Guide Quests right now. New guides will appear as you unlock features."
          />
        </>
      );
    }

    return (
      <div className="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <GuideQuestHandInAlert
          result={hand_in_result}
          on_close={clearHandInResult}
        />
        <GuideQuestSelector
          quests={data.quests}
          selected_quest_id={selectedQuest.id}
          on_select={setSelectedQuestId}
        />
        {renderWalkthroughError()}
        {renderQuest(selectedQuest)}
      </div>
    );
  };

  return (
    <ContainerWithTitle
      manageSectionVisibility={on_close}
      title="The Next Guide Quest"
    >
      <Card>{renderContent()}</Card>
    </ContainerWithTitle>
  );
};

export default GuideQuest;
