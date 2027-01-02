import { match } from 'ts-pattern';

import { FloatingCardHeaderVariant } from '../enums/floating-card-header-variant';

export const floatingCardBorderStyles = (
  variant: FloatingCardHeaderVariant
): string =>
  match(variant)
    .with(
      FloatingCardHeaderVariant.SUCCESS,
      () => 'border-emerald-600 dark:border-emerald-500'
    )
    .otherwise(() => 'border-gray-500 dark:border-gray-700');

export const floatingCardHeaderStyles = (
  variant: FloatingCardHeaderVariant
): string =>
  match(variant)
    .with(
      FloatingCardHeaderVariant.SUCCESS,
      () =>
        'border-b-emerald-800 bg-emerald-700 text-white dark:border-b-emerald-900 dark:bg-emerald-800'
    )
    .otherwise(
      () =>
        'border-b-gray-500 bg-gray-400 dark:border-b-gray-600 dark:bg-gray-800'
    );

export const floatingCardCloseIconStyles = (
  variant: FloatingCardHeaderVariant
): string =>
  match(variant)
    .with(FloatingCardHeaderVariant.SUCCESS, () => 'text-white')
    .otherwise(() => 'text-rose-600 dark:text-rose-500');
