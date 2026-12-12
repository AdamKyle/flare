import { match } from 'ts-pattern';

import { CardVariant } from '../../cards/enums/variant-card-variant';

import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';

export const resolveClassRankCardVariant = (
  variant: ProgressBarVariant
): CardVariant =>
  match(variant)
    .with(ProgressBarVariant.PRIMARY, () => CardVariant.CLASS_RANK_CURRENT)
    .with(ProgressBarVariant.DE_YORK, () => CardVariant.CLASS_RANK_MASTERED)
    .with(ProgressBarVariant.SUMMER, () => CardVariant.CLASS_RANK_LOCKED)
    .otherwise(() => CardVariant.CLASS_RANK_UNLOCKED);
