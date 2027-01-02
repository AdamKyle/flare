import React, { ReactNode } from 'react';

import GuideQuestContentBlocks from './guide-quest-content-blocks';
import GuideQuestInstructionsBoxProps from './types/guide-quest-instructions-box-props';
import { formatGuideQuestRewardText } from '../utils/format-guide-quest-reward-text';

import ActionBox from 'ui/action-boxes/action-box-base';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';

const GUIDE_INSTRUCTIONS_PROSE_CLASS_NAME =
  'prose dark:prose-invert max-w-none break-words dark:prose-p:text-gray-100 dark:prose-li:text-gray-100 dark:prose-strong:text-gray-100';

const GuideQuestInstructionsBox = ({
  quest,
  can_hand_in,
  actions,
}: GuideQuestInstructionsBoxProps): ReactNode => {
  const variant = can_hand_in
    ? ActionBoxVariant.SUCCESS
    : ActionBoxVariant.PRIMARY;
  const rewardText = formatGuideQuestRewardText(quest);
  const readyText =
    rewardText === ''
      ? 'All requirements done. Hand it in now.'
      : `All requirements done. Hand it in to collect ${rewardText}.`;

  const renderReadyMessage = () => {
    if (!can_hand_in) {
      return null;
    }

    return (
      <p className="mb-3 flex items-start gap-2 font-semibold">
        <i className="fas fa-check-circle mt-1" aria-hidden="true" />
        <span>{readyText}</span>
      </p>
    );
  };

  return (
    <section aria-labelledby="guide-quest-instructions">
      <ActionBox
        variant={variant}
        actions={
          <>
            {renderReadyMessage()}
            {actions}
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
            <GuideQuestContentBlocks blocks={quest.mobile_instructions} />
          </div>
          <div className="hidden md:block">
            <GuideQuestContentBlocks blocks={quest.desktop_instructions} />
          </div>
        </div>
      </ActionBox>
    </section>
  );
};

export default GuideQuestInstructionsBox;
