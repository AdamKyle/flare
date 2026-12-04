import { match } from 'ts-pattern';

import { CardVariant } from '../../enums/variant-card-variant';

const glacierThemeStyles =
  'bg-glacier-100 text-glacier-900 hover:bg-glacier-200 dark:bg-glacier-100 dark:text-glacier-900 dark:hover:bg-glacier-200';

export const sizeVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.NPC,
      CardVariant.MONSTER,
      CardVariant.QUEST_ITEM,
      () => 'p-3 shadow-sm'
    )
    .with(
      CardVariant.CLASS_PREREQUISITE,
      CardVariant.CLASS_RANK_CURRENT,
      CardVariant.CLASS_RANK_MASTERED,
      CardVariant.CLASS_RANK_UNLOCKED,
      CardVariant.CLASS_RANK_LOCKED,
      () => 'p-3'
    )
    .otherwise(() => 'p-4 shadow-md');

export const variantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.UNIT,
      () =>
        'border-daintree-300 bg-daintree-100 text-daintree-900 dark:border-daintree-700 dark:bg-daintree-950 dark:text-daintree-100'
    )
    .with(
      CardVariant.BUILDING,
      () =>
        'border-ferra-300 bg-ferra-100 text-ferra-900 dark:border-ferra-700 dark:bg-ferra-950 dark:text-ferra-100'
    )
    .with(
      CardVariant.PASSIVE_SKILL,
      () =>
        'border-taupe-gray-300 bg-taupe-gray-100 text-taupe-gray-900 dark:border-taupe-gray-700 dark:bg-taupe-gray-950 dark:text-taupe-gray-100'
    )
    .with(
      CardVariant.LOCATION,
      () =>
        'border-emerald-700 bg-emerald-50 text-emerald-900 hover:bg-emerald-100 dark:border-emerald-500 dark:bg-emerald-950 dark:text-emerald-100 dark:hover:bg-emerald-900'
    )
    .with(
      CardVariant.QUEST,
      () => `border-glacier-800 dark:border-glacier-500 ${glacierThemeStyles}`
    )
    .with(
      CardVariant.QUEST_COMPLETED,
      () => `border-emerald-700 dark:border-emerald-500 ${glacierThemeStyles}`
    )
    .with(
      CardVariant.QUEST_PARENT_LOCKED,
      () => `border-rose-700 dark:border-rose-500 ${glacierThemeStyles}`
    )
    .with(
      CardVariant.QUEST_PREREQUISITE_LOCKED,
      () => `border-marigold-800 dark:border-marigold-500 ${glacierThemeStyles}`
    )
    .with(
      CardVariant.QUEST_AVAILABLE,
      () => `border-danube-800 dark:border-danube-500 ${glacierThemeStyles}`
    )
    .with(
      CardVariant.NPC,
      () =>
        'border-terracotta-600 bg-terracotta-50 text-terracotta-900 hover:bg-terracotta-100 dark:border-terracotta-500 dark:bg-terracotta-100 dark:text-terracotta-900 dark:hover:bg-terracotta-200'
    )
    .with(
      CardVariant.MONSTER,
      () => `border-glacier-300 dark:border-glacier-300 ${glacierThemeStyles}`
    )
    .with(
      CardVariant.CLASS_PREREQUISITE,
      () =>
        'border-danube-400 bg-danube-100 text-danube-900 dark:border-danube-500 dark:bg-danube-900 dark:text-danube-100'
    )
    .with(
      CardVariant.CLASS_RANK_CURRENT,
      () =>
        'border-danube-300 bg-danube text-danube-900 hover:bg-danube-100 dark:border-danube-500 dark:bg-danube-900 dark:text-danube-100 dark:hover:bg-danube-800'
    )
    .with(
      CardVariant.CLASS_RANK_MASTERED,
      () =>
        'border-de-york-400 bg-de-york-100 text-de-york-900 hover:bg-de-york-200 dark:border-de-york-500 dark:bg-de-york-900 dark:text-de-york-100 dark:hover:bg-de-york-800'
    )
    .with(
      CardVariant.CLASS_RANK_UNLOCKED,
      () =>
        'border-glacier-400 bg-glacier-100 text-glacier-900 hover:bg-glacier-200 dark:border-glacier-500 dark:bg-glacier-900 dark:text-glacier-100 dark:hover:bg-glacier-800'
    )
    .with(
      CardVariant.CLASS_RANK_LOCKED,
      () =>
        'border-mango-tango-400 bg-mango-tango-100 text-mango-tango-900 hover:bg-mango-tango-200 dark:border-mango-tango-500 dark:bg-mango-tango-900 dark:text-mango-tango-100 dark:hover:bg-mango-tango-800'
    )
    .with(
      CardVariant.QUEST_ITEM,
      () =>
        'border-marigold-800 bg-marigold-100 text-marigold-900 hover:bg-marigold-200 dark:border-marigold-500 dark:bg-marigold-100 dark:text-marigold-900 dark:hover:bg-marigold-200'
    )
    .otherwise(() => '');

export const interactiveVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.UNIT,
      () =>
        'hover:bg-daintree-200 focus-visible:ring-daintree-400 dark:hover:bg-daintree-900 dark:focus-visible:ring-daintree-500'
    )
    .with(
      CardVariant.BUILDING,
      () =>
        'hover:bg-ferra-200 focus-visible:ring-ferra-400 dark:hover:bg-ferra-900 dark:focus-visible:ring-ferra-500'
    )
    .with(
      CardVariant.PASSIVE_SKILL,
      () =>
        'hover:bg-taupe-gray-200 focus-visible:ring-taupe-gray-400 dark:hover:bg-taupe-gray-900 dark:focus-visible:ring-taupe-gray-500'
    )
    .with(
      CardVariant.LOCATION,
      () => 'focus-visible:ring-emerald-500 dark:focus-visible:ring-emerald-300'
    )
    .with(
      CardVariant.QUEST,
      CardVariant.QUEST_COMPLETED,
      CardVariant.QUEST_PARENT_LOCKED,
      CardVariant.QUEST_PREREQUISITE_LOCKED,
      CardVariant.QUEST_AVAILABLE,
      () =>
        'rounded-sm focus-visible:ring-glacier-500 dark:focus-visible:ring-glacier-500'
    )
    .with(
      CardVariant.NPC,
      () =>
        'focus-visible:ring-terracotta-500 dark:focus-visible:ring-terracotta-300'
    )
    .with(
      CardVariant.MONSTER,
      () => 'focus-visible:ring-glacier-500 dark:focus-visible:ring-glacier-500'
    )
    .with(
      CardVariant.CLASS_PREREQUISITE,
      () =>
        'cursor-pointer hover:bg-danube-200 focus-visible:ring-danube-500 dark:hover:bg-danube-800 dark:focus-visible:ring-danube-300'
    )
    .with(
      CardVariant.CLASS_RANK_CURRENT,
      CardVariant.CLASS_RANK_MASTERED,
      CardVariant.CLASS_RANK_UNLOCKED,
      CardVariant.CLASS_RANK_LOCKED,
      () =>
        'cursor-pointer focus-visible:ring-danube-500 dark:focus-visible:ring-danube-300'
    )
    .with(
      CardVariant.QUEST_ITEM,
      () =>
        'focus-visible:ring-marigold-800 dark:focus-visible:ring-marigold-800'
    )
    .otherwise(() => '');

export const surfaceVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.CLASS_RANK_CURRENT,
      () =>
        'border-danube-300 bg-danube dark:border-danube-500 dark:bg-danube-900'
    )
    .with(
      CardVariant.CLASS_RANK_MASTERED,
      () =>
        'border-de-york-300 bg-de-york-50 dark:border-de-york-500 dark:bg-de-york-900'
    )
    .with(
      CardVariant.CLASS_RANK_UNLOCKED,
      () =>
        'border-glacier-300 bg-glacier-50 dark:border-glacier-500 dark:bg-glacier-900'
    )
    .with(
      CardVariant.CLASS_RANK_LOCKED,
      () =>
        'border-mango-tango-300 bg-mango-tango dark:border-mango-tango-500 dark:bg-mango-tango-900'
    )
    .otherwise(() => '');

export const secondaryTextVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(CardVariant.UNIT, () => 'text-daintree-700 dark:text-daintree-300')
    .with(CardVariant.BUILDING, () => 'text-ferra-700 dark:text-ferra-300')
    .with(
      CardVariant.PASSIVE_SKILL,
      () => 'text-taupe-gray-700 dark:text-taupe-gray-300'
    )
    .with(CardVariant.LOCATION, () => 'text-emerald-700 dark:text-emerald-200')
    .with(
      CardVariant.QUEST,
      CardVariant.QUEST_COMPLETED,
      CardVariant.QUEST_PARENT_LOCKED,
      CardVariant.QUEST_PREREQUISITE_LOCKED,
      CardVariant.QUEST_AVAILABLE,
      CardVariant.MONSTER,
      () => 'text-glacier-700 dark:text-glacier-700'
    )
    .with(CardVariant.NPC, () => 'text-terracotta-700 dark:text-terracotta-900')
    .with(
      CardVariant.CLASS_PREREQUISITE,
      () => 'text-danube-700 dark:text-danube-200'
    )
    .with(
      CardVariant.CLASS_RANK_CURRENT,
      () => 'text-danube-800 dark:text-danube-200'
    )
    .with(
      CardVariant.CLASS_RANK_MASTERED,
      () => 'text-de-york-800 dark:text-de-york-200'
    )
    .with(
      CardVariant.CLASS_RANK_UNLOCKED,
      () => 'text-glacier-800 dark:text-glacier-200'
    )
    .with(
      CardVariant.CLASS_RANK_LOCKED,
      () => 'text-mango-tango-800 dark:text-mango-tango-200'
    )
    .otherwise(() => '');
