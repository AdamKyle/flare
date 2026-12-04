import { match } from 'ts-pattern';

interface TieredGem {
  tier: number;
}

export const gemSlotFocusRingStyles = (gem: TieredGem): string => {
  return match(gem)
    .with({ tier: 2 }, () => 'focus:ring-green-800')
    .with({ tier: 3 }, () => 'focus:ring-amber-800')
    .with({ tier: 4 }, () => 'focus:ring-marigold-800')
    .otherwise(() => 'focus:ring-gray-800');
};

const tieredGemTextColor = (gem: TieredGem, fallback: string): string => {
  return match(gem)
    .with({ tier: 2 }, () => 'text-green-700 dark:text-green-600')
    .with({ tier: 3 }, () => 'text-amber-600 dark:text-amber-500')
    .with({ tier: 4 }, () => 'text-marigold-800 dark:text-marigold-400')
    .otherwise(() => fallback);
};

export const gemSlotTextColor = (gem: TieredGem): string => {
  return tieredGemTextColor(gem, 'text-gray-600 dark:text-gray-700');
};

export const getGemSlotTitleTextColor = (gem: TieredGem): string => {
  return tieredGemTextColor(gem, 'text-gray-600 dark:text-gray-300');
};
