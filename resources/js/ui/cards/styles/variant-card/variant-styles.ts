import { match } from 'ts-pattern';

import { CardVariant } from '../../enums/variant-card-variant';

export const variantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.UNIT,
      () =>
        'border-daintree-300 bg-daintree-100 text-daintree-900 dark:border-daintree-700 dark:bg-daintree-950 dark:text-daintree-100'
    )
    .otherwise(() => '');

export const interactiveVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(
      CardVariant.UNIT,
      () =>
        'hover:bg-daintree-200 focus-visible:ring-daintree-400 dark:hover:bg-daintree-900 dark:focus-visible:ring-daintree-500'
    )
    .otherwise(() => '');

export const secondaryTextVariantStyles = (variant: CardVariant): string =>
  match(variant)
    .with(CardVariant.UNIT, () => 'text-daintree-700 dark:text-daintree-300')
    .otherwise(() => '');
