import React, { ReactNode } from 'react';

import GuideQuestRewardsProps from './types/guide-quest-rewards-props';
import CurrencyDisplay from '../../../reusable-components/currency/currency-display';
import { CurrencyDisplayMode } from '../../../reusable-components/currency/enums/currency-display-mode';
import QuestCurrencyRow from '../../../reusable-components/quest/types/quest-currency-row';
import { buildGuideQuestRewardRows } from '../utils/build-guide-quest-reward-rows';

import { formatNumberWithCommas } from 'game-utils/format-number';

const GuideQuestRewardChips = ({
  quest,
}: GuideQuestRewardsProps): ReactNode => {
  const currencyRows = buildGuideQuestRewardRows(quest);
  const xpReward = quest.xp_reward ?? 0;

  const renderCurrencyChip = (row: QuestCurrencyRow) => (
    <li key={row.label}>
      <CurrencyDisplay
        currency={row.currency}
        amount={row.value}
        display_mode={CurrencyDisplayMode.EXACT}
      />
    </li>
  );

  const renderXpChip = () => {
    if (xpReward === 0) {
      return null;
    }

    return (
      <li className="inline-flex items-center gap-1">
        <i className="fas fa-star" aria-hidden="true" />
        <span>{formatNumberWithCommas(xpReward)} XP</span>
      </li>
    );
  };

  return (
    <ul className="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
      {currencyRows.map(renderCurrencyChip)}
      {renderXpChip()}
    </ul>
  );
};

export default GuideQuestRewardChips;
