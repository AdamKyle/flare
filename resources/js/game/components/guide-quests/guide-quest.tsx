import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useEffect, useState } from 'react';
import ReactMarkdown from 'react-markdown';

import GuideQuestDefinition from './api/definitions/guide-quest-definition';
import GuideQuestContentBlocks from './components/guide-quest-content-blocks';
import GuideQuestHandInAlert from './components/guide-quest-hand-in-alert';
import GuideQuestHandInButton from './components/guide-quest-hand-in-button';
import GuideQuestInstructionsBox from './components/guide-quest-instructions-box';
import GuideQuestRequirements from './components/guide-quest-requirements';
import GuideQuestRequirementsProgress from './components/guide-quest-requirements-progress';
import GuideQuestRewards from './components/guide-quest-rewards';
import GuideQuestSelector from './components/guide-quest-selector';
import GuideQuestShowMeButton from './components/guide-quest-show-me-button';
import { GuideQuestRequirementTone } from './enums/guide-quest-requirement-tone';
import { GuideQuestWalkthroughStatus } from './enums/guide-quest-walkthrough-status';
import { useGuideQuestData } from './hooks/use-guide-quest-data';
import { useGuideQuestShowMeBlocker } from './hooks/use-guide-quest-show-me-blocker';
import GuideQuestProps from './types/guide-quest-props';
import { buildGuideQuestRequirementRows } from './utils/build-guide-quest-requirement-rows';
import { useGuideWalkthrough } from './walkthrough/hooks/use-guide-walkthrough';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';
import Card from 'ui/cards/card';
import ContainerWithTitle from 'ui/container/container-with-title';
import EmptyState from 'ui/empty-state/empty-state';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import Separator from 'ui/separator/separator';

const GUIDE_TEXT_PROSE_CLASS_NAME =
  'prose dark:prose-invert max-w-none break-words';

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
  const showMeBlocker = useGuideQuestShowMeBlocker(selectedQuest);
  const { clearWalkthroughError } = walkthrough;

  useEffect(() => clearHandInResult, [clearHandInResult]);

  useEffect(() => {
    clearWalkthroughError();
  }, [clearWalkthroughError]);

  // The guide screen hides the game card, so it closes first: resuming checks
  // whether the saved step's target is on screen.
  const handleStartWalkthrough = (startOver: boolean): void => {
    if (!selectedQuest) {
      return;
    }

    on_close();
    void walkthrough.startWalkthrough(selectedQuest.id, startOver);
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
      <GuideQuestShowMeButton
        loading={walkthrough.loading}
        disabled={showMeBlocker !== null}
        on_click={() => handleStartWalkthrough(false)}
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
        disabled={walkthrough.loading || showMeBlocker !== null}
        on_click={() => handleStartWalkthrough(true)}
        variant={ButtonVariant.READABLE_LINK}
        additional_css="self-center"
      />
    );
  };

  const renderHandInButton = (
    quest: GuideQuestDefinition,
    canHandIn: boolean
  ) => (
    <GuideQuestHandInButton
      handing_in={handing_in}
      disabled={!canHandIn}
      on_click={() => handleHandIn(quest.id)}
    />
  );

  const renderShowMeBlocker = () => {
    if (!showMeBlocker) {
      return null;
    }

    return <Alert variant={AlertVariant.WARNING}>{showMeBlocker}</Alert>;
  };

  const renderButtons = (quest: GuideQuestDefinition, canHandIn: boolean) => {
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

  const renderActions = (quest: GuideQuestDefinition, canHandIn: boolean) => (
    <div className="flex flex-col gap-3">
      {renderShowMeBlocker()}
      {renderButtons(quest, canHandIn)}
    </div>
  );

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
            <GuideQuestContentBlocks blocks={quest.intro_text} />
          </div>
        </section>

        <GuideQuestInstructionsBox
          quest={quest}
          can_hand_in={canHandIn}
          actions={renderActions(quest, canHandIn)}
        />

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
