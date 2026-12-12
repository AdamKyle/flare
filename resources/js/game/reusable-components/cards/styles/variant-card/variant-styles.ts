import { match } from 'ts-pattern';

import { CardVariant } from 'ui/cards/enums/variant-card-variant';

const marigoldItemStyles =
  'border-marigold-800 bg-marigold-100 text-marigold-900 hover:bg-marigold-200 dark:border-marigold-500 dark:bg-marigold-100 dark:text-marigold-900 dark:hover:bg-marigold-200';

const glacierThemeStyles =
  'bg-glacier-100 text-glacier-900 hover:bg-glacier-200 dark:bg-glacier-100 dark:text-glacier-900 dark:hover:bg-glacier-200';

const itemRowLayoutStyles = 'items-center space-x-4 my-4';

export const layoutVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.ITEM_COSMIC,
      CardVariant.ITEM_MYTHIC,
      CardVariant.ITEM_UNIQUE,
      CardVariant.ITEM_HOLY,
      CardVariant.ITEM_AFFIX_ONE,
      CardVariant.ITEM_AFFIX_TWO,
      CardVariant.ITEM_TRINKET,
      CardVariant.ITEM_ARTIFACT,
      CardVariant.ITEM_QUEST,
      CardVariant.ITEM_CURRENCY_CACHE,
      CardVariant.ITEM_USABLE,
      CardVariant.ITEM_DEFAULT,
      () => itemRowLayoutStyles
    )
    .with(
      CardVariant.GEM_SLOT_TIER_TWO,
      CardVariant.GEM_SLOT_TIER_THREE,
      CardVariant.GEM_SLOT_TIER_FOUR,
      CardVariant.GEM_SLOT_DEFAULT,
      () => `relative ${itemRowLayoutStyles}`
    )
    .otherwise(() => 'items-start gap-3 transition-colors');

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
    .with(CardVariant.GEM_PROGRESS, () => 'p-4')
    .otherwise(() => 'p-4 shadow-md');

export const variantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.UNIT,
      () =>
        'border-daintree-300 bg-daintree-100 text-daintree-900 dark:border-daintree-700 dark:bg-daintree-950 dark:text-daintree-100'
    )
    .with(
      CardVariant.PLAYER,
      () =>
        'border-daintree-800 bg-daintree-100 text-daintree-900 dark:border-daintree-500 dark:bg-daintree-100 dark:text-daintree-900'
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
      CardVariant.ITEM_QUEST,
      () => marigoldItemStyles
    )
    .with(
      CardVariant.ITEM_COSMIC,
      () =>
        'border-cosmic-colors-800 bg-cosmic-colors-100 text-cosmic-colors-900 hover:bg-cosmic-colors-200 dark:border-cosmic-colors-500 dark:bg-cosmic-colors-100 dark:text-cosmic-colors-900 dark:hover:bg-cosmic-colors-200'
    )
    .with(
      CardVariant.ITEM_MYTHIC,
      () =>
        'border-amber-800 bg-amber-100 text-amber-900 hover:bg-amber-200 dark:border-amber-500 dark:bg-amber-100 dark:text-amber-900 dark:hover:bg-amber-200'
    )
    .with(
      CardVariant.ITEM_UNIQUE,
      () =>
        'border-green-800 bg-green-100 text-green-900 hover:bg-green-200 dark:border-green-500 dark:bg-green-100 dark:text-green-900 dark:hover:bg-green-200'
    )
    .with(
      CardVariant.ITEM_HOLY,
      () =>
        'border-sky-800 bg-sky-100 text-sky-900 hover:bg-sky-200 dark:border-sky-500 dark:bg-sky-100 dark:text-sky-900 dark:hover:bg-sky-200'
    )
    .with(
      CardVariant.ITEM_AFFIX_ONE,
      () =>
        'border-blue-500 bg-blue-100 text-blue-900 hover:bg-blue-200 dark:border-blue-500 dark:bg-blue-100 dark:text-blue-900 dark:hover:bg-blue-200'
    )
    .with(
      CardVariant.ITEM_AFFIX_TWO,
      () =>
        'border-fuchsia-800 bg-fuchsia-100 text-fuchsia-900 hover:bg-fuchsia-200 dark:border-fuchsia-300 dark:bg-fuchsia-100 dark:text-fuchsia-900 dark:hover:bg-fuchsia-200'
    )
    .with(
      CardVariant.ITEM_TRINKET,
      () =>
        'border-red-800 bg-red-100 text-red-900 hover:bg-red-200 dark:border-red-500 dark:bg-red-100 dark:text-red-900 dark:hover:bg-red-200'
    )
    .with(
      CardVariant.ITEM_ARTIFACT,
      () =>
        'border-artifact-colors-800 bg-artifact-colors-100 text-artifact-colors-900 hover:bg-artifact-colors-200 dark:border-artifact-colors-500 dark:bg-artifact-colors-100 dark:text-artifact-colors-900 dark:hover:bg-artifact-colors-200'
    )
    .with(
      CardVariant.ITEM_CURRENCY_CACHE,
      () =>
        'border-ferra-800 bg-ferra-100 text-ferra-900 hover:bg-ferra-200 dark:border-ferra-500 dark:bg-ferra-100 dark:text-ferra-900 dark:hover:bg-ferra-200'
    )
    .with(
      CardVariant.ITEM_USABLE,
      () =>
        'border-wisp-pink-800 bg-wisp-pink-100 text-wisp-pink-900 hover:bg-wisp-pink-200 dark:border-wisp-pink-500 dark:bg-wisp-pink-100 dark:text-wisp-pink-900 dark:hover:bg-wisp-pink-200'
    )
    .with(
      CardVariant.ITEM_DEFAULT,
      () =>
        'border-gray-800 bg-gray-100 text-gray-900 hover:bg-gray-200 dark:border-gray-500 dark:bg-gray-200 dark:text-gray-900 dark:hover:bg-gray-300'
    )
    .with(
      CardVariant.GEM_SLOT_TIER_TWO,
      () =>
        'border-green-800 bg-green-200 hover:bg-green-300 dark:border-green-500 dark:bg-green-100 dark:hover:bg-green-200'
    )
    .with(
      CardVariant.GEM_SLOT_TIER_THREE,
      () =>
        'border-amber-800 bg-amber-200 hover:bg-amber-300 dark:border-amber-500 dark:bg-amber-100 dark:hover:bg-amber-200'
    )
    .with(
      CardVariant.GEM_SLOT_TIER_FOUR,
      () =>
        'border-marigold-800 bg-marigold-200 hover:bg-marigold-300 dark:border-marigold-500 dark:bg-marigold-100 dark:hover:bg-marigold-200'
    )
    .with(
      CardVariant.GEM_SLOT_DEFAULT,
      () =>
        'border-gray-800 bg-gray-200 hover:bg-gray-300 dark:border-gray-500 dark:bg-gray-200 dark:hover:bg-gray-300'
    )
    .with(
      CardVariant.GEM_PROGRESS,
      () =>
        'border-glacier-200 bg-glacier-50 text-glacier-900 dark:border-glacier-700 dark:bg-glacier-900 dark:text-glacier-100'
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
    .with(
      CardVariant.ITEM_COSMIC,
      () =>
        'focus:ring-2 focus:ring-cosmic-colors-800 dark:focus:ring-cosmic-colors-800'
    )
    .with(
      CardVariant.ITEM_MYTHIC,
      () => 'focus:ring-2 focus:ring-amber-800 dark:focus:ring-amber-800'
    )
    .with(
      CardVariant.ITEM_UNIQUE,
      () => 'focus:ring-2 focus:ring-green-800 dark:focus:ring-green-800'
    )
    .with(
      CardVariant.ITEM_HOLY,
      () => 'focus:ring-2 focus:ring-sky-800 dark:focus:ring-sky-800'
    )
    .with(
      CardVariant.ITEM_AFFIX_ONE,
      () => 'focus:ring-2 focus:ring-blue-800 dark:focus:ring-blue-800'
    )
    .with(
      CardVariant.ITEM_AFFIX_TWO,
      () => 'focus:ring-2 focus:ring-fuchsia-800 dark:focus:ring-fuchsia-800'
    )
    .with(
      CardVariant.ITEM_TRINKET,
      () => 'focus:ring-2 focus:ring-red-800 dark:focus:ring-red-800'
    )
    .with(
      CardVariant.ITEM_ARTIFACT,
      () =>
        'focus:ring-2 focus:ring-artifact-colors-800 dark:focus:ring-artifact-colors-800'
    )
    .with(
      CardVariant.ITEM_QUEST,
      () => 'focus:ring-2 focus:ring-marigold-800 dark:focus:ring-marigold-800'
    )
    .with(
      CardVariant.ITEM_CURRENCY_CACHE,
      () => 'focus:ring-2 focus:ring-ferra-800 dark:focus:ring-ferra-800'
    )
    .with(
      CardVariant.ITEM_USABLE,
      () =>
        'focus:ring-2 focus:ring-wisp-pink-800 dark:focus:ring-wisp-pink-800'
    )
    .with(
      CardVariant.ITEM_DEFAULT,
      () => 'focus:ring-2 focus:ring-gray-800 dark:focus:ring-gray-800'
    )
    .otherwise(() => '');

export const surfaceVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.QUEST_ITEM_RELATIONSHIP,
      () =>
        'border-glacier-200 bg-glacier-50 dark:border-glacier-800 dark:bg-glacier-900'
    )
    .with(
      CardVariant.CURRENCY_CACHE,
      () =>
        'border-ferra-300 bg-ferra-50 text-ferra-900 dark:border-ferra-700 dark:bg-ferra-950 dark:text-ferra-100'
    )
    .with(
      CardVariant.ADMIN_ROLLED_GEM,
      () =>
        'border-mulled-wine-300 bg-mulled-wine-50 dark:border-mulled-wine-700 dark:bg-mulled-wine-950'
    )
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
    .with(CardVariant.PLAYER, () => 'text-daintree-700 dark:text-daintree-700')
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
