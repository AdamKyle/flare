import { match } from 'ts-pattern';

import ItemColorFieldsDefinition from './item-color-fields-definition';

export const planeTextItemColors = (
  item: ItemColorFieldsDefinition
): string => {
  return match(item)
    .with(
      { is_cosmic: true },
      () => 'text-cosmic-colors-700 dark:text-cosmic-colors-500'
    )
    .with({ is_mythic: true }, () => 'text-amber-600 dark:text-amber-500')
    .with({ is_unique: true }, () => 'text-green-700 dark:text-green-500')
    .when(
      (item) => item.holy_stacks_applied > 0,
      () => 'text-sky-700 dark:text-sky-500'
    )
    .with({ affix_count: 1 }, () => 'text-blue-500')
    .with({ affix_count: 2 }, () => 'text-fuchsia-800 dark:text-fuchsia-500')

    .with({ type: 'trinket' }, () => 'text-red-700 dark:text-red-400')
    .with(
      { type: 'artifact' },
      () => 'text-artifact-colors-800 dark:text-artifact-colors-500'
    )
    .with({ type: 'quest' }, () => 'text-marigold-800 dark:text-marigold-500')

    .when(
      (item) => item.currency_cache_type != null,
      () => 'text-ferra-700 dark:text-ferra-400'
    )
    .when(
      (item) =>
        item.usable || (item.holy_level ?? 0) > 0 || item.damages_kingdoms,
      () => 'text-wisp-pink-700 dark:text-wisp-pink-500'
    )
    .otherwise(() => 'text-gray-600 dark:text-gray-400');
};
