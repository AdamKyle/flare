import { CurrencyType } from '../../../reusable-components/currency/enums/currency-type';
import QuestCurrencyRow from '../../../reusable-components/quest/types/quest-currency-row';
import GuideQuestDefinition from '../api/definitions/guide-quest-definition';

export const buildGuideQuestRewardRows = (
  quest: GuideQuestDefinition
): QuestCurrencyRow[] =>
  [
    {
      label: 'Gold',
      currency: CurrencyType.GOLD,
      value: quest.gold_reward ?? 0,
    },
    {
      label: 'Gold Dust',
      currency: CurrencyType.GOLD_DUST,
      value: quest.gold_dust_reward ?? 0,
    },
    {
      label: 'Shards',
      currency: CurrencyType.SHARDS,
      value: quest.shards_reward ?? 0,
    },
  ].filter((row) => row.value !== 0);
