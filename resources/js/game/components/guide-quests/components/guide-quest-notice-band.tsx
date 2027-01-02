import React, { ReactNode } from 'react';

import GuideQuestNoticeBandProps from './types/guide-quest-notice-band-props';
import { useGuideQuestData } from '../hooks/use-guide-quest-data';
import { useManageGuideQuestsVisibility } from '../hooks/use-manage-guide-quests-visibility';
import { formatGuideQuestRewardText } from '../utils/format-guide-quest-reward-text';
import { resolveGuideCardQuest } from '../utils/resolve-guide-card-quest';

const GuideQuestNoticeBand = ({
  is_screen_stacked,
}: GuideQuestNoticeBandProps): ReactNode => {
  const { data } = useGuideQuestData();
  const { showGuideQuests, openGuideQuestsScreen } =
    useManageGuideQuestsVisibility();

  const cardQuest = resolveGuideCardQuest(data);
  const isGuideEnabled = data?.guide_enabled ?? false;
  const isReady = cardQuest?.can_hand_in ?? false;
  const shouldShowBand =
    is_screen_stacked && isGuideEnabled && isReady && !showGuideQuests;
  const rewardText = cardQuest
    ? formatGuideQuestRewardText(cardQuest.quest)
    : '';
  const handInText =
    rewardText === '' ? 'Hand it in now.' : `Hand it in now for ${rewardText}.`;

  if (!cardQuest || !shouldShowBand) {
    return null;
  }

  return (
    <div className="sticky top-0 z-30">
      <button
        type="button"
        onClick={openGuideQuestsScreen}
        className="block w-full bg-emerald-700 text-white shadow-md hover:bg-emerald-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-200 focus-visible:ring-inset dark:bg-emerald-800 dark:text-white dark:hover:bg-emerald-700"
      >
        <span className="mx-auto flex w-full max-w-[90rem] flex-col gap-2 px-4 py-3 text-left sm:flex-row sm:items-center sm:gap-4">
          <span className="flex min-w-0 flex-1 items-start gap-3">
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-emerald-700 dark:bg-white dark:text-emerald-800">
              <i className="fas fa-check" aria-hidden="true" />
            </span>
            <span className="min-w-0">
              <span className="block font-semibold">
                Guide Quest complete: {cardQuest.quest.name}
              </span>
              <span className="block text-sm">{handInText}</span>
            </span>
          </span>
          <span className="inline-flex shrink-0 items-center justify-center gap-2 self-stretch rounded-lg bg-white px-4 py-2 text-sm font-semibold text-emerald-800 shadow sm:self-auto dark:bg-white dark:text-emerald-800">
            Open guide quest
            <i className="fas fa-arrow-right" aria-hidden="true" />
          </span>
        </span>
      </button>
    </div>
  );
};

export default GuideQuestNoticeBand;
