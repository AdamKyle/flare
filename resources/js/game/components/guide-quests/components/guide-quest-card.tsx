import ApiErrorAlert from 'api-handler/components/api-error-alert';
import clsx from 'clsx';
import React, { ReactNode, useState } from 'react';

import GuideQuestHandInAlert from './guide-quest-hand-in-alert';
import GuideQuestHandInButton from './guide-quest-hand-in-button';
import GuideQuestReadyBody from './guide-quest-ready-body';
import GuideQuestRequirements from './guide-quest-requirements';
import GuideQuestRequirementsProgress from './guide-quest-requirements-progress';
import GuideQuestRewards from './guide-quest-rewards';
import GuideQuestShowMeButton from './guide-quest-show-me-button';
import GuideQuestCardProps from './types/guide-quest-card-props';
import { FloatingCardHeaderVariant } from '../../actions/components/icon-section/enums/floating-card-header-variant';
import FloatingCard from '../../actions/components/icon-section/floating-card';
import { GuideQuestRequirementTone } from '../enums/guide-quest-requirement-tone';
import { useGuideCardReadyPop } from '../hooks/use-guide-card-ready-pop';
import { useGuideQuestData } from '../hooks/use-guide-quest-data';
import { useGuideQuestShowMeBlocker } from '../hooks/use-guide-quest-show-me-blocker';
import { useManageGuideCardVisibility } from '../hooks/use-manage-guide-card-visibility';
import { useManageGuideQuestsVisibility } from '../hooks/use-manage-guide-quests-visibility';
import GuideCardQuestDefinition from '../types/guide-card-quest-definition';
import { resolveGuideCardQuest } from '../utils/resolve-guide-card-quest';
import { useGuideWalkthrough } from '../walkthrough/hooks/use-guide-walkthrough';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';

const GuideQuestCard = ({ is_compact }: GuideQuestCardProps): ReactNode => {
  const {
    data,
    error,
    handing_in,
    hand_in_result,
    handInGuideQuest,
    clearHandInResult,
  } = useGuideQuestData();
  const walkthrough = useGuideWalkthrough();
  const { closeGuideCard } = useManageGuideCardVisibility();
  const { openGuideQuestsScreen } = useManageGuideQuestsVisibility();
  const [showDetails, setShowDetails] = useState(false);

  const cardQuest = resolveGuideCardQuest(data);
  const showMeBlocker = useGuideQuestShowMeBlocker(cardQuest?.quest ?? null);
  const isPopping = useGuideCardReadyPop(
    cardQuest?.quest.id ?? null,
    cardQuest?.can_hand_in ?? false
  );

  const isReady = cardQuest?.can_hand_in ?? false;
  const isShort = is_compact && !showDetails;
  const cardTitle = isReady ? 'Guide Quest complete' : 'Guide Quest';
  const headerVariant = isReady
    ? FloatingCardHeaderVariant.SUCCESS
    : FloatingCardHeaderVariant.DEFAULT;

  const handleHandIn = (guideQuestId: number): void => {
    walkthrough.clearWalkthroughError();
    void handInGuideQuest(guideQuestId);
  };

  const handleShowMe = (guideQuestId: number): void => {
    void walkthrough.startWalkthrough(guideQuestId, false);
  };

  const handleClose = (): void => {
    walkthrough.clearWalkthroughError();
    closeGuideCard();
  };

  const handleShowDetails = (): void => setShowDetails(true);
  const handleHideDetails = (): void => setShowDetails(false);

  const renderStatus = (card: GuideCardQuestDefinition) => {
    if (card.can_hand_in) {
      return (
        <p className="flex items-center gap-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
          <i className="fas fa-check-circle" aria-hidden="true" />
          Ready to hand in
        </p>
      );
    }

    const doneCount = card.rows.filter((row) => row.is_done).length;

    return (
      <p className="text-sm text-gray-800 dark:text-gray-200">
        {doneCount} of {card.rows.length} requirements done
      </p>
    );
  };

  const renderHeading = (card: GuideCardQuestDefinition) => (
    <div>
      <h4 className="text-marigold-700 dark:text-marigold-200 text-base font-semibold">
        {card.quest.name}
      </h4>
      {renderStatus(card)}
    </div>
  );

  const renderErrors = () => (
    <>
      {renderError(walkthrough.error)}
      {renderError(error)}
    </>
  );

  const renderError = (message: string | null) => {
    if (!message) {
      return null;
    }

    return <ApiErrorAlert apiError={message} />;
  };

  const renderShowMeButton = (card: GuideCardQuestDefinition) => {
    if (!card.quest.has_walkthrough) {
      return null;
    }

    return (
      <GuideQuestShowMeButton
        loading={walkthrough.loading}
        disabled={showMeBlocker !== null}
        on_click={() => handleShowMe(card.quest.id)}
      />
    );
  };

  const renderShowMeBlocker = () => {
    if (!showMeBlocker) {
      return null;
    }

    return <Alert variant={AlertVariant.WARNING}>{showMeBlocker}</Alert>;
  };

  const renderReadLink = () => (
    <LinkButton
      label="Read the story and instructions"
      on_click={openGuideQuestsScreen}
      variant={ButtonVariant.READABLE_LINK}
      additional_css="self-start"
    />
  );

  const renderHideDetails = () => {
    if (!is_compact) {
      return null;
    }

    return (
      <LinkButton
        label="Hide quest details"
        on_click={handleHideDetails}
        variant={ButtonVariant.READABLE_LINK}
        additional_css="self-start"
        aria_expanded
      />
    );
  };

  const renderShort = (card: GuideCardQuestDefinition) => (
    <div className="flex flex-col gap-3">
      {renderErrors()}
      {renderHeading(card)}
      <LinkButton
        label="Show quest details"
        on_click={handleShowDetails}
        variant={ButtonVariant.READABLE_LINK}
        additional_css="self-start"
        aria_expanded={false}
      />
    </div>
  );

  const renderFull = (card: GuideCardQuestDefinition) => (
    <div className="flex flex-col gap-4">
      <GuideQuestHandInAlert
        result={hand_in_result}
        on_close={clearHandInResult}
      />
      {renderErrors()}
      {renderHeading(card)}
      <div>
        <GuideQuestRequirementsProgress
          rows={card.rows}
          label_id="guide-card-requirements-progress"
        />
        <GuideQuestRequirements
          rows={card.rows}
          tone={GuideQuestRequirementTone.DEFAULT}
        />
      </div>
      <div>
        <p className="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-200">
          Rewards
        </p>
        <GuideQuestRewards quest={card.quest} />
      </div>
      {renderShowMeBlocker()}
      <div className="flex flex-col gap-3 sm:flex-row">
        {renderShowMeButton(card)}
        <GuideQuestHandInButton
          handing_in={handing_in}
          disabled={!card.can_hand_in}
          on_click={() => handleHandIn(card.quest.id)}
        />
      </div>
      {renderReadLink()}
      {renderHideDetails()}
    </div>
  );

  const renderReady = (card: GuideCardQuestDefinition) => (
    <div className="flex flex-col gap-4">
      {renderErrors()}
      <GuideQuestReadyBody
        card={card}
        handing_in={handing_in}
        on_hand_in={() => handleHandIn(card.quest.id)}
      />
      {renderReadLink()}
    </div>
  );

  const renderBody = (card: GuideCardQuestDefinition) => {
    if (card.can_hand_in) {
      return renderReady(card);
    }

    if (isShort) {
      return renderShort(card);
    }

    return renderFull(card);
  };

  if (!cardQuest) {
    return null;
  }

  return (
    <div
      className={clsx('w-full rounded-md', {
        'guide-card-ready-pop': isPopping,
      })}
    >
      <FloatingCard
        title={cardTitle}
        close_action={handleClose}
        header_variant={headerVariant}
      >
        {renderBody(cardQuest)}
      </FloatingCard>
    </div>
  );
};

export default GuideQuestCard;
