import { match } from 'ts-pattern';

interface TieredGem {
  tier: number;
}

export const gemSlotFocusRingStyles = (gem: TieredGem): string => {
  return match(gem)
    .with(
      { tier: 2 },
      () => 'focus:ring-emerald-800 dark:focus:ring-emerald-400'
    )
    .with(
      { tier: 3 },
      () => 'focus:ring-mango-tango-800 dark:focus:ring-mango-tango-400'
    )
    .with(
      { tier: 4 },
      () => 'focus:ring-marigold-800 dark:focus:ring-marigold-400'
    )
    .otherwise(() => 'focus:ring-gray-800 dark:focus:ring-gray-300');
};

const tieredGemTextColor = (gem: TieredGem, fallback: string): string => {
  return match(gem)
    .with({ tier: 2 }, () => 'text-emerald-700 dark:text-emerald-500')
    .with({ tier: 3 }, () => 'text-mango-tango-800 dark:text-mango-tango-500')
    .with({ tier: 4 }, () => 'text-marigold-800 dark:text-marigold-400')
    .otherwise(() => fallback);
};

export const gemSlotTextColor = (gem: TieredGem): string => {
  return tieredGemTextColor(gem, 'text-gray-700 dark:text-gray-400');
};

export const getGemSlotTitleTextColor = (gem: TieredGem): string => {
  return tieredGemTextColor(gem, 'text-gray-700 dark:text-gray-300');
};
