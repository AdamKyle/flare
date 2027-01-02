import { buildGuideQuestRewardRows } from './build-guide-quest-reward-rows';
import GuideQuestDefinition from '../api/definitions/guide-quest-definition';

import { formatNumberWithCommas } from 'game-utils/format-number';

export const formatGuideQuestRewardText = (
  quest: GuideQuestDefinition
): string => {
  const rewardParts = buildGuideQuestRewardRows(quest).map(
    (row) => `${formatNumberWithCommas(row.value)} ${row.label}`
  );
  const xpReward = quest.xp_reward ?? 0;

  if (xpReward !== 0) {
    rewardParts.push(`${formatNumberWithCommas(xpReward)} XP`);
  }

  return rewardParts.join(' and ');
};
