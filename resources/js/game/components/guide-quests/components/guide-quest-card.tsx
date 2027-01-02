import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import GuideQuestHandInAlert from './guide-quest-hand-in-alert';
import GuideQuestLinkButton from './guide-quest-link-button';
import GuideQuestRequirements from './guide-quest-requirements';
import GuideQuestRequirementsProgress from './guide-quest-requirements-progress';
import GuideQuestRewards from './guide-quest-rewards';
import GuideQuestCardProps from './types/guide-quest-card-props';
import FloatingCard from '../../actions/components/icon-section/floating-card';
import { GuideQuestRequirementTone } from '../enums/guide-quest-requirement-tone';
import { useGuideQuestData } from '../hooks/use-guide-quest-data';
import { useManageGuideCardVisibility } from '../hooks/use-manage-guide-card-visibility';
import { useManageGuideQuestsVisibility } from '../hooks/use-manage-guide-quests-visibility';
import GuideCardQuestDefinition from '../types/guide-card-quest-definition';
import { resolveGuideCardQuest } from '../utils/resolve-guide-card-quest';
import { useGuideWalkthrough } from '../walkthrough/hooks/use-guide-walkthrough';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const GuideQuestCard = ({ is_compact }: GuideQuestCardProps): ReactNode => {
  const {
    data,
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
  const isShort = is_compact && !showDetails;
  const showMeLabel = walkthrough.loading ? 'Loading guide…' : 'Show me';
  const handInLabel = handing_in ? 'Handing in…' : 'Hand In';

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

  const renderHandInButton = (card: GuideCardQuestDefinition) => (
    <Button
      label={handInLabel}
      aria_busy={handing_in}
      disabled={!card.can_hand_in || handing_in}
      on_click={() => handleHandIn(card.quest.id)}
      variant={ButtonVariant.SUCCESS}
    />
  );

  const renderShowMeButton = (card: GuideCardQuestDefinition) => {
    if (!card.quest.has_walkthrough) {
      return null;
    }

    return (
      <Button
        label={showMeLabel}
        aria_busy={walkthrough.loading}
        disabled={walkthrough.loading}
        on_click={() => handleShowMe(card.quest.id)}
        variant={ButtonVariant.PRIMARY}
      />
    );
  };

  const renderWalkthroughError = () => {
    if (!walkthrough.error) {
      return null;
    }

    return <ApiErrorAlert apiError={walkthrough.error} />;
  };

  const renderHideDetails = () => {
    if (!is_compact) {
      return null;
    }

    return (
      <GuideQuestLinkButton
        label="Hide quest details"
        on_click={handleHideDetails}
        aria_expanded
      />
    );
  };

  const renderShort = (card: GuideCardQuestDefinition) => {
    const handInButton = card.can_hand_in ? renderHandInButton(card) : null;

    return (
      <div className="flex flex-col gap-3">
        {renderWalkthroughError()}
        {renderHeading(card)}
        <div className="flex flex-wrap items-center gap-3">
          {handInButton}
          <GuideQuestLinkButton
            label="Show quest details"
            on_click={handleShowDetails}
            aria_expanded={false}
          />
        </div>
      </div>
    );
  };

  const renderFull = (card: GuideCardQuestDefinition) => (
    <div className="flex flex-col gap-4">
      <GuideQuestHandInAlert
        result={hand_in_result}
        on_close={clearHandInResult}
      />
      {renderWalkthroughError()}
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
      <div className="flex flex-col gap-3 sm:flex-row">
        {renderShowMeButton(card)}
        {renderHandInButton(card)}
      </div>
      <GuideQuestLinkButton
        label="Read the story and instructions"
        on_click={openGuideQuestsScreen}
      />
      {renderHideDetails()}
    </div>
  );

  if (!cardQuest) {
    return null;
  }

  return (
    <FloatingCard title="Guide Quest" close_action={handleClose}>
      {isShort ? renderShort(cardQuest) : renderFull(cardQuest)}
    </FloatingCard>
  );
};

export default GuideQuestCard;
