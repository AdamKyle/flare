import React, { ReactNode } from 'react';

import GuideQuestRewardsProps from './types/guide-quest-rewards-props';
import CurrencyDisplay from '../../../reusable-components/currency/currency-display';
import { CurrencyDisplayMode } from '../../../reusable-components/currency/enums/currency-display-mode';
import QuestCurrencyRow from '../../../reusable-components/quest/types/quest-currency-row';
import { buildGuideQuestRewardRows } from '../utils/build-guide-quest-reward-rows';

import { formatNumberWithCommas } from 'game-utils/format-number';

import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';

const GuideQuestRewards = ({ quest }: GuideQuestRewardsProps): ReactNode => {
  const currencyRows = buildGuideQuestRewardRows(quest);
  const xpReward = quest.xp_reward ?? 0;
  const hasRewards = currencyRows.length > 0 || xpReward !== 0;

  const renderCurrencyRow = (row: QuestCurrencyRow) => (
    <React.Fragment key={row.label}>
      <Dt>{row.label}</Dt>
      <Dd>
        <CurrencyDisplay
          currency={row.currency}
          amount={row.value}
          display_mode={CurrencyDisplayMode.EXACT}
          show_label={false}
        />
      </Dd>
    </React.Fragment>
  );

  const renderXpReward = () => {
    if (xpReward === 0) {
      return null;
    }

    return (
      <>
        <Dt>XP</Dt>
        <Dd>{formatNumberWithCommas(xpReward)}</Dd>
      </>
    );
  };

  if (!hasRewards) {
    return (
      <p className="text-sm text-gray-700 dark:text-gray-300">
        No rewards for this guide quest.
      </p>
    );
  }

  return (
    <Dl>
      {currencyRows.map(renderCurrencyRow)}
      {renderXpReward()}
    </Dl>
  );
};

export default GuideQuestRewards;
