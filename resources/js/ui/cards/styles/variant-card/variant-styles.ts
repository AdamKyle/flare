import { match } from 'ts-pattern';

import { CardVariant } from '../../enums/variant-card-variant';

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
    .otherwise(() => '');
