import React, { ReactNode } from 'react';

import GuideQuestRequirements from './guide-quest-requirements';
import GuideQuestRewardChips from './guide-quest-reward-chips';
import GuideQuestReadyBodyProps from './types/guide-quest-ready-body-props';
import { GuideQuestRequirementTone } from '../enums/guide-quest-requirement-tone';
import { formatGuideQuestRewardText } from '../utils/format-guide-quest-reward-text';

import ActionBox from 'ui/action-boxes/action-box-base';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const GuideQuestReadyBody = ({
  card,
  handing_in,
  on_hand_in,
}: GuideQuestReadyBodyProps): ReactNode => {
  const hasRewards = formatGuideQuestRewardText(card.quest) !== '';
  const handInLabel = handing_in ? 'Handing in…' : 'Hand In';

  const renderRewards = () => {
    if (!hasRewards) {
      return null;
    }

    return (
      <div className="flex flex-wrap items-center gap-2 text-sm font-semibold">
        <span>You get:</span>
        <GuideQuestRewardChips quest={card.quest} />
      </div>
    );
  };

  return (
    <ActionBox
      variant={ActionBoxVariant.SUCCESS}
      actions={
        <div className="flex flex-col gap-3">
          <GuideQuestRequirements
            rows={card.rows}
            tone={GuideQuestRequirementTone.READY_BAND}
          />
          {renderRewards()}
          <Button
            label={handInLabel}
            aria_busy={handing_in}
            disabled={handing_in}
            on_click={on_hand_in}
            variant={ButtonVariant.SUCCESS}
            additional_css="w-full py-3 text-base"
          />
        </div>
      }
    >
      <p className="text-xs font-semibold tracking-wide text-emerald-800 uppercase dark:text-emerald-100">
        All requirements done
      </p>
      <h4 className="text-lg font-semibold break-words">
        {card.quest.name} is ready to hand in
      </h4>
    </ActionBox>
  );
};

export default GuideQuestReadyBody;
